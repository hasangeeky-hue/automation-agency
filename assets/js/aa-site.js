/* Site glue: the short form at the bottom of every page hands its two answers to the
   consultation pop-up (which holds the full questionnaire, the consent box and the booking step). */
(function () {
  document.addEventListener("submit", function (e) {
    var f = e.target;
    if (!f || !f.closest || !f.closest("#consult")) return;
    e.preventDefault();
    var modal = document.getElementById("consultModal");
    if (!modal) return;
    var biz = f.querySelector("#biz"), mail = f.querySelector("#mail");
    var mBiz = modal.querySelector('[name="cf_biz"]'), mMail = modal.querySelector('[name="cf_email"]');
    if (mBiz && biz && biz.value) mBiz.value = biz.value;
    if (mMail && mail && mail.value) mMail.value = mail.value;
    var b = document.createElement("button");
    b.type = "button";
    b.hidden = true;
    b.setAttribute("data-open-consult", "");
    document.body.appendChild(b);
    b.click();
    document.body.removeChild(b);
  });
})();
