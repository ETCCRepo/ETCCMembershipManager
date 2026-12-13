/* emails.js — pure helpers for the Emails tab (no DOM). Mirrors lib.php's membership_email_fill_template
 * so the client-side preview matches exactly what the server will send.
 */
(function (global) {
  "use strict";

  function fillTemplate(tpl, member) {
    var first = (member && String(member.firstName || "").trim()) || "there";
    return {
      subject: String((tpl && tpl.subject) || "").split("{FirstName}").join(first),
      body: String((tpl && tpl.body) || "").split("{FirstName}").join(first)
    };
  }

  // Mirrors lib.php membership_email_signature_text() so the client preview matches what actually sends.
  function signatureText() {
    return "\n\n----------------------------------------\nAlvin Crown\nETCC Membership Coordinator\nEmail: etccwebsite.membership@gmail.com\nWebsite: https://www.etccwebsite.com/";
  }

  var api = { fillTemplate: fillTemplate, signatureText: signatureText };
  if (typeof module !== "undefined" && module.exports) module.exports = api;
  else global.MembershipEmails = api;
})(typeof window !== "undefined" ? window : this);
