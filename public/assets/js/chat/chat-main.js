window.ChatApp = window.ChatApp || {};
window.ChatApp.main = window.ChatApp.main || {};

window.ChatApp.main.start = function () {
  console.log("ChatApp.main.start()");

  // ✅ Base URL robuste (supporte /public/ et /private/ + override via config)
  var baseUrl = (window.ChatApp.config && window.ChatApp.config.baseUrl)
    ? String(window.ChatApp.config.baseUrl).replace(/\/$/, "")
    : (function () {
        var p = window.location.pathname;

        // retire /public/... ou /private/...
        p = p.replace(/\/(public|private)\/.*/i, "");
        // retire /xxx.html (si jamais on lance depuis une page html racine)
        p = p.replace(/\/[^\/]+\.html$/i, "");
        // trim slash final
        p = p.replace(/\/$/, "");
        return p;
      })();

  console.log("baseUrl:", baseUrl);

  var STORAGE_DOMAINE_KEY = "assistant_domaine_id";

  var chat = document.getElementById("chat");
  var msg = document.getElementById("msg");
  var send = document.getElementById("send");
  var resetBtn = document.getElementById("reset");
  var domaineSelect = document.getElementById("domaineSelect");
  var titleEl = document.getElementById("convTitle");
  var convListEl = document.getElementById("convList");

  // ---- Active conversation (UX)
  var ACTIVE_CONV_KEY = "active_conversation_id";

  function setActiveConversationId(id) {
    if (!id) localStorage.removeItem(ACTIVE_CONV_KEY);
    else localStorage.setItem(ACTIVE_CONV_KEY, String(id));
  }

  function getActiveConversationId() {
    var v = localStorage.getItem(ACTIVE_CONV_KEY);
    return v ? parseInt(v, 10) : 0;
  }

  console.log("DOM:", { chat, msg, send, resetBtn, domaineSelect, titleEl, convListEl });

  function getSelectedDomaineId() {
    var v = localStorage.getItem(STORAGE_DOMAINE_KEY);
    return v ? parseInt(v, 10) : 0;
  }
  function setSelectedDomaineId(id) {
    localStorage.setItem(STORAGE_DOMAINE_KEY, String(id));
  }

  async function loadDomaines() {
    var url = baseUrl + "/api/domaines.php";
    console.log("DOMAINES URL:", url);

    var res = await fetch(url, { credentials: "include" });
    var raw = await res.text();

    var data;
    try { data = JSON.parse(raw); }
    catch (e) { throw new Error("Domaines: réponse non-JSON"); }

    if (!res.ok || !data.ok) throw new Error("Impossible de charger les domaines");
    return data.domaines || [];
  }

  async function loadConversationTitles(domaineId) {
    var visitorId = window.ChatApp.session.getVisitorId();
    var url = baseUrl + "/api/conversations_list.php?domaine_id=" + encodeURIComponent(domaineId) +
              "&visitor_id=" + encodeURIComponent(visitorId);

    var res = await fetch(url, { credentials: "include" });
    var raw = await res.text();

    var data;
    try { data = JSON.parse(raw); }
    catch (e) { throw new Error("Liste: réponse non-JSON"); }

    if (!res.ok || !data.ok) {
      throw new Error((data && data.error) ? data.error : ("Liste: HTTP " + res.status));
    }
    return data.conversations || [];
  }

  async function renderConversationList(domaineId) {
    if (!convListEl) return;

    convListEl.innerHTML = "";
    try {
      var convs = await loadConversationTitles(domaineId);

      if (!convs.length) {
        convListEl.innerHTML = '<div class="text-muted small">Aucune conversation</div>';
        return;
      }

      convs.forEach(function (c) {
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "list-group-item list-group-item-action";
        btn.textContent = c.title ? c.title : ("Conversation #" + c.id);

        // highlight active
        var activeId = getActiveConversationId();
        if (activeId && activeId === c.id) btn.classList.add("active");

        btn.addEventListener("click", async function () {
          console.log("Conversation choisie:", c.id, "session_id:", c.session_id);
          setActiveConversationId(c.id);

          try {
            var data = await window.ChatApp.api.getHistoryByConversationId({
              baseUrl: baseUrl,
              conversationId: c.id,
              visitorId: window.ChatApp.session.getVisitorId(),
              limit: 30
            });

            // Title
            if (titleEl) {
              titleEl.textContent = (data.title && String(data.title).trim())
                ? data.title
                : (c.title || "Nouvelle conversation");
            }

            // Messages
            chat.innerHTML = "";
            if (!data.messages || data.messages.length === 0) {
              window.ChatApp.ui.addBubble(chat, "assistant", "Historique vide.");
              return;
            }

            data.messages.forEach(function (m) {
              window.ChatApp.ui.addBubble(chat, m.role, m.content);
            });

            chat.scrollTop = chat.scrollHeight;

            // reprendre la conversation (session_id)
            var newSid = (data.conversation && data.conversation.session_id)
              ? data.conversation.session_id
              : (c.session_id || "");

            if (newSid && window.ChatApp.session.setSessionId) {
              window.ChatApp.session.setSessionId(newSid);
            }

            await renderConversationList(domaineId);
            msg.focus();
          } catch (e) {
            console.error("CLICK load history error:", e);
            window.ChatApp.ui.addBubble(chat, "assistant", "Impossible de charger cette conversation.");
          }
        });

        convListEl.appendChild(btn);
      });

    } catch (e) {
      console.error("LIST ERROR:", e);
      convListEl.innerHTML = '<div class="text-danger small">Erreur chargement liste</div>';
    }
  }

  async function renderHistory(domaineId) {
    var sid = window.ChatApp.session.getSessionId();
    console.log("HISTORY -> domaine:", domaineId, "session:", sid);

    if (titleEl) titleEl.textContent = "Chargement...";
    chat.innerHTML = "";

    try {
      var hist = await window.ChatApp.api.getHistory({
        baseUrl: baseUrl,
        domaineId: domaineId,
        sessionId: sid,
        limit: 30
      });

      if (!hist || !hist.ok) throw new Error("Historique invalide");

      if (titleEl) {
        titleEl.textContent = (hist.title && String(hist.title).trim())
          ? hist.title
          : "Nouvelle conversation";
      }

      if (!hist.messages || hist.messages.length === 0) {
        window.ChatApp.ui.addBubble(chat, "assistant", "Historique vide. Démarrez une conversation 🙂");
        return;
      }

      hist.messages.forEach(function (m) {
        window.ChatApp.ui.addBubble(chat, m.role, m.content);
      });

      chat.scrollTop = chat.scrollHeight;

    } catch (e) {
      console.error("renderHistory error:", e);
      if (titleEl) titleEl.textContent = "Nouvelle conversation";
      window.ChatApp.ui.addBubble(chat, "assistant", "Impossible de charger l’historique.");
    }
  }

  async function initDomaines() {
    try {
      var domaines = await loadDomaines();

      while (domaineSelect.options.length > 1) domaineSelect.remove(1);

      domaines.forEach(function (d) {
        var opt = document.createElement("option");
        opt.value = d.id;
        opt.textContent = d.nom;
        domaineSelect.appendChild(opt);
      });

      var saved = getSelectedDomaineId();
      if (saved) {
        domaineSelect.value = String(saved);
      } else if (domaines.length > 0) {
        domaineSelect.value = String(domaines[0].id);
        setSelectedDomaineId(domaines[0].id);
      }

      var currentDomaineId = parseInt(domaineSelect.value, 10) || 0;
      if (currentDomaineId) {
        await renderConversationList(currentDomaineId);

        var activeId = getActiveConversationId();
        if (activeId) {
          try {
            var data = await window.ChatApp.api.getHistoryByConversationId({
              baseUrl: baseUrl,
              conversationId: activeId,
              visitorId: window.ChatApp.session.getVisitorId(),
              limit: 30
            });

            if (titleEl) {
              titleEl.textContent = (data.title && String(data.title).trim())
                ? data.title
                : "Nouvelle conversation";
            }

            chat.innerHTML = "";
            if (data.messages && data.messages.length) {
              data.messages.forEach(function (m) {
                window.ChatApp.ui.addBubble(chat, m.role, m.content);
              });
              chat.scrollTop = chat.scrollHeight;
            } else {
              window.ChatApp.ui.addBubble(chat, "assistant", "Historique vide.");
            }

            if (data.conversation && data.conversation.session_id && window.ChatApp.session.setSessionId) {
              window.ChatApp.session.setSessionId(data.conversation.session_id);
            }

            await renderConversationList(currentDomaineId);

          } catch (e) {
            console.error("Auto-load active conversation failed:", e);
            await renderHistory(currentDomaineId);
          }
        } else {
          await renderHistory(currentDomaineId);
        }
      }
    } catch (e) {
      console.error(e);
      window.ChatApp.ui.addBubble(chat, "assistant", "Erreur lors du chargement des domaines.");
    }
  }

  if (domaineSelect) {
    domaineSelect.addEventListener("change", async function () {
      var id = parseInt(domaineSelect.value, 10) || 0;
      setSelectedDomaineId(id);

      window.ChatApp.session.resetSessionId();
      setActiveConversationId(0);

      chat.innerHTML = "";
      if (titleEl) titleEl.textContent = "Nouvelle conversation";
      window.ChatApp.ui.addBubble(chat, "assistant", "Domaine sélectionné. Nouvelle conversation démarrée.");
      msg.focus();

      if (id) await renderConversationList(id);
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener("click", async function () {
      window.ChatApp.session.resetSessionId();
      setActiveConversationId(0);

      chat.innerHTML = "";
      if (titleEl) titleEl.textContent = "Nouvelle conversation";
      window.ChatApp.ui.addBubble(chat, "assistant", "Nouvelle conversation.");
      msg.focus();

      var domaineId = parseInt(domaineSelect.value, 10) || getSelectedDomaineId();
      if (domaineId) await renderConversationList(domaineId);
    });
  }

  async function handleSend() {
    var text = msg.value.trim();
    if (!text) return;

    var domaineId = parseInt(domaineSelect.value, 10) || getSelectedDomaineId();
    if (!domaineId) {
      window.ChatApp.ui.addBubble(chat, "assistant", "Veuillez choisir un domaine avant d’envoyer un message.");
      return;
    }

    var sid = window.ChatApp.session.getSessionId();
    console.log("SEND -> domaine:", domaineId, "session:", sid);

    msg.value = "";
    window.ChatApp.ui.addBubble(chat, "user", text);
    window.ChatApp.ui.setTyping(chat, true);
    send.disabled = true;

    try {
      var data = await window.ChatApp.api.sendToApi({
        baseUrl: baseUrl,
        domaineId: domaineId,
        sessionId: sid,
        message: text
      });

      window.ChatApp.ui.addBubble(chat, "assistant", data.assistant);
      if (titleEl && data.title) titleEl.textContent = data.title;

      await renderConversationList(domaineId);
      chat.scrollTop = chat.scrollHeight;

    } catch (e) {
      console.error(e);
      window.ChatApp.ui.addBubble(chat, "assistant", "Une erreur est survenue. Merci de réessayer.");
    } finally {
      window.ChatApp.ui.setTyping(chat, false);
      send.disabled = false;
      msg.focus();
    }
  }

  if (send) send.addEventListener("click", handleSend);
  if (msg) {
    msg.addEventListener("keydown", function (e) {
      if (e.key === "Enter") handleSend();
    });
  }

  initDomaines();
};

// ✅ Auto-start seulement si on ne l’a pas déjà démarré
document.addEventListener("DOMContentLoaded", function () {
  if (!window.ChatApp.__started) {
    window.ChatApp.__started = true;
    window.ChatApp.main.start();
  }
});