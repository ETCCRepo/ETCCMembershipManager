/* maps.js — pure data helpers for the Maps tab (no DOM, no Leaflet). Rendering (app.js) lazily
 * loads vendor/leaflet* and vendor/zip-centroids.txt and uses these helpers to turn the current
 * member/household pool into map points. Members are plotted at their ZIP code's centroid, never
 * at a street address — the app never sends a member's name or street address to a map tile
 * provider, only ZIP-level aggregate counts/points.
 */
(function (global) {
  "use strict";

  // Parses deploy/zip-centroids.txt ("ZIP,LAT,LNG" per line, from the US Census Bureau's public
  // Gazetteer ZCTA file) into a lookup object { "37901": [lat, lng], ... }.
  function parseZipCentroids(text) {
    var out = {};
    if (!text) return out;
    var lines = String(text).split("\n");
    for (var i = 0; i < lines.length; i++) {
      var line = lines[i];
      if (!line) continue;
      var parts = line.split(",");
      if (parts.length < 3) continue;
      var zip = parts[0].trim();
      var lat = parseFloat(parts[1]);
      var lng = parseFloat(parts[2]);
      if (!zip || isNaN(lat) || isNaN(lng)) continue;
      out[zip] = [lat, lng];
    }
    return out;
  }

  function zip5(z) {
    var m = /^(\d{5})/.exec(String(z || ""));
    return m ? m[1] : "";
  }

  // One point per member/household that has a resolvable ZIP, at that ZIP's centroid.
  // `rows` is whatever pool the caller already filtered (active/role/show-members-or-households,
  // matching the rest of the app's conventions) — this function only geocodes and counts, it
  // never re-applies status/role filtering itself.
  function pointsForRows(rows, zipIndex) {
    var pts = [], unresolved = 0;
    rows = rows || [];
    zipIndex = zipIndex || {};
    for (var i = 0; i < rows.length; i++) {
      var z = zip5(rows[i].zip);
      var ll = z && zipIndex[z];
      if (!ll) { unresolved++; continue; }
      pts.push({ zip: z, lat: ll[0], lng: ll[1] });
    }
    return { points: pts, unresolved: unresolved };
  }

  // Aggregates per-member points into one entry per ZIP with a count, for the heat map (weight)
  // and the dot map (dot size) — keeps the DOM/canvas from placing hundreds of exactly overlapping
  // markers at the same centroid.
  function aggregateByZip(points) {
    var byZip = {}, order = [];
    for (var i = 0; i < points.length; i++) {
      var p = points[i];
      if (!byZip[p.zip]) { byZip[p.zip] = { zip: p.zip, lat: p.lat, lng: p.lng, count: 0 }; order.push(p.zip); }
      byZip[p.zip].count++;
    }
    return order.map(function (z) { return byZip[z]; });
  }

  var api = { parseZipCentroids: parseZipCentroids, zip5: zip5, pointsForRows: pointsForRows, aggregateByZip: aggregateByZip };
  if (typeof module !== "undefined" && module.exports) module.exports = api;
  else global.MembershipMaps = api;
})(typeof window !== "undefined" ? window : this);
