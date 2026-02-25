window.ChatApp = window.ChatApp || {};
window.ChatApp.session = window.ChatApp.session || {};


window.ChatApp.session.setSessionId = function (sid) {
  localStorage.setItem("session_id", sid);
};


window.ChatApp.session.getSessionId = function () {
  var sid = localStorage.getItem("assistant_session_id");
  if (!sid) {
    // fallback si crypto.randomUUID n'existe pas
    sid = (window.crypto && crypto.randomUUID)
      ? crypto.randomUUID()
      : ("sid-" + Date.now() + "-" + Math.random().toString(16).slice(2));
    localStorage.setItem("assistant_session_id", sid);
  }
  return sid;
};

window.ChatApp.session.resetSessionId = function () {
  localStorage.removeItem("assistant_session_id");
};


window.ChatApp.session.getVisitorId = function () {
  var key = "visitor_id";
  var v = localStorage.getItem(key);
  if (v) return v;

  // UUID v4 simple (compatible navigateur moderne)
  v = (crypto.randomUUID) ? crypto.randomUUID() :
      "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, function (c) {
        var r = Math.random() * 16 | 0, v = c === "x" ? r : (r & 0x3 | 0x8);
        return v.toString(16);
      });

  localStorage.setItem(key, v);
  return v;
};

window.ChatApp = window.ChatApp || {};
window.ChatApp.session = window.ChatApp.session || {};

window.ChatApp.session.getVisitorId = function () {
  var key = "visitor_id";
  var v = localStorage.getItem(key);
  if (v) return v;

  v = (crypto && crypto.randomUUID)
    ? crypto.randomUUID()
    : "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, function (c) {
        var r = Math.random() * 16 | 0, n = c === "x" ? r : (r & 0x3 | 0x8);
        return n.toString(16);
      });

  localStorage.setItem(key, v);
  return v;
};

