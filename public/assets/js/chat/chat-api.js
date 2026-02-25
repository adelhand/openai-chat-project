window.ChatApp = window.ChatApp || {};
window.ChatApp.api = window.ChatApp.api || {};

console.log("CHAT-API VERSION: 2026-02-11-FIX-1");
window.__CHAT_API_VERSION__ = "2026-02-11-FIX-1";

window.ChatApp.api.sendToApi = async function (options) {
  var baseUrl = options.baseUrl;
  var domaineId = options.domaineId;
  var sessionId = options.sessionId;
  var message = options.message;

  var res = await fetch(baseUrl + "/api/chat.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      domaine_id: domaineId,
      session_id: sessionId,
      visitor_id: window.ChatApp.session.getVisitorId(),
      message: message
    })
  });

  var raw = await res.text();
  var data;
  try { data = JSON.parse(raw); }
  catch (e) { throw new Error("Réponse serveur invalide (non JSON)."); }

  if (!res.ok || !data.ok) {
    throw new Error((data && data.error) ? data.error : ("Erreur serveur (" + res.status + ")."));
  }
  return data;
};

window.ChatApp.api.getHistory = async function (options) {
  var baseUrl = options.baseUrl;
  var domaineId = options.domaineId;
  var sessionId = options.sessionId;
  var limit = options.limit || 30;

  var url = baseUrl + "/api/history.php?domaine_id=" + encodeURIComponent(domaineId) +
            "&session_id=" + encodeURIComponent(sessionId) +
            "&limit=" + encodeURIComponent(limit);

  var res = await fetch(url);
  var raw = await res.text();

  var data;
  try { data = JSON.parse(raw); }
  catch (e) { throw new Error("Réponse historique invalide (non JSON)."); }

  if (!res.ok || !data.ok) {
    throw new Error((data && data.error) ? data.error : ("Erreur historique (" + res.status + ")."));
  }
  return data;
};

window.ChatApp.api.getConversationList = async function (options) {
  var baseUrl = options.baseUrl;
  var domaineId = options.domaineId;
  var visitorId = options.visitorId;

  var url = baseUrl + "/api/conversations_list.php?domaine_id=" + encodeURIComponent(domaineId) +
            "&visitor_id=" + encodeURIComponent(visitorId);

  var res = await fetch(url);
  var raw = await res.text();

  var data;
  try { data = JSON.parse(raw); }
  catch (e) { throw new Error("Liste: réponse non-JSON"); }

  if (!res.ok || !data.ok) {
    throw new Error((data && data.error) ? data.error : ("Liste: HTTP " + res.status));
  }
  return data.conversations || [];
};

// ✅ IMPORTANT: utilise history.php (conversation_id + visitor_id)
window.ChatApp.api.getHistoryByConversationId = async function (options) {
  var baseUrl = options.baseUrl;
  var conversationId = options.conversationId;
  var visitorId = options.visitorId;
  var limit = options.limit || 30;

  var url = baseUrl + "/api/history.php?conversation_id=" + encodeURIComponent(conversationId) +
            "&visitor_id=" + encodeURIComponent(visitorId) +
            "&limit=" + encodeURIComponent(limit);

  var res = await fetch(url);
  var raw = await res.text();

  var data;
  try { data = JSON.parse(raw); }
  catch (e) { throw new Error("Historique: réponse non-JSON"); }

  if (!res.ok || !data.ok) {
    throw new Error((data && data.error) ? data.error : ("Historique: HTTP " + res.status));
  }
  return data;
};
