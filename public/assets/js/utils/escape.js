window.ChatApp = window.ChatApp || {};
window.ChatApp.utils = window.ChatApp.utils || {};

window.ChatApp.utils.escapeHtml = function (s) {
  return String(s).replace(/[&<>"']/g, function (c) {
    return ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      "\"": "&quot;",
      "'": "&#39;"
    })[c];
  });
};

