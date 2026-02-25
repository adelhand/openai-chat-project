window.ChatApp = window.ChatApp || {};
window.ChatApp.ui = window.ChatApp.ui || {};

window.ChatApp.ui.addBubble = function (chatEl, role, text) {
  var escapeHtml = window.ChatApp.utils.escapeHtml;

  var div = document.createElement("div");
  div.className = "mb-2";
  div.innerHTML =
    '<div class="fw-bold small ' + (role === "user" ? "text-primary" : "text-success") + '">' +
      (role === "user" ? "Vous" : "Assistant") +
    '</div>' +
    '<div class="p-2 rounded border bg-light">' + escapeHtml(text) + '</div>';

  chatEl.appendChild(div);
  chatEl.scrollTop = chatEl.scrollHeight;
};

window.ChatApp.ui.setTyping = function (chatEl, on) {
  var el = chatEl.querySelector('[data-typing="1"]');

  if (on && !el) {
    el = document.createElement("div");
    el.dataset.typing = "1";
    el.className = "small text-muted mt-2";
    el.textContent = "Assistant écrit…";
    chatEl.appendChild(el);
    chatEl.scrollTop = chatEl.scrollHeight;
  }

  if (!on && el) {
    el.remove();
  }
};
