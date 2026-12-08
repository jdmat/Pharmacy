<?php
require 'config.php';
require_role(['customer']);
page_top('AI Chatbot');
?>
<div class="panel">
  <div class="bot-head"><span class="avatar"><?= icon('chat') ?></span><div><b>PharmaBot</b><small>Online · General medicine information</small></div></div>
  <div id="chat"><div class="msg bot">Hello! Ask me about a medicine's use, price, availability, proper use, or side effects.
I give general information only. I cannot diagnose or prescribe.</div></div>
  <div class="chips"><button type="button">What is paracetamol used for?</button><button type="button">Is cetirizine available?</button><button type="button">How much is ibuprofen?</button><button type="button">Side effects of loperamide</button></div>
  <form id="chatForm"><input id="text" placeholder="e.g. What is paracetamol used for?" maxlength="300" autocomplete="off" required><button>Send</button></form>
</div>
<script>
const chat = document.getElementById('chat'), input = document.getElementById('text');
function add(text, who) {
    const d = document.createElement('div'); d.className = 'msg ' + who; d.textContent = text;
    chat.appendChild(d); chat.scrollTop = chat.scrollHeight;
}
document.querySelectorAll('.chips button').forEach(b => b.onclick = () => {
    input.value = b.textContent; document.getElementById('chatForm').requestSubmit();
});
document.getElementById('chatForm').onsubmit = async e => {
    e.preventDefault();
    const message = input.value.trim(); if (!message) return;
    add(message, 'me'); input.value = '';
    const wait = document.createElement('div'); wait.className = 'msg bot typing';
    wait.innerHTML = '<i></i><i></i><i></i>'; chat.appendChild(wait); chat.scrollTop = chat.scrollHeight;
    try {
        const res = await fetch('chat_api.php', {method: 'POST', body: new URLSearchParams({message, csrf: '<?= csrf() ?>'})});
        const data = await res.json(); wait.remove(); add(data.reply, 'bot');
    } catch (err) { wait.remove(); add('Sorry, something went wrong. Please try again.', 'bot'); }
};
const asked = new URLSearchParams(location.search).get('ask');
if (asked) { history.replaceState(null, '', 'chatbot.php'); input.value = asked.slice(0, 300); document.getElementById('chatForm').requestSubmit(); }
</script>
<?php page_end();
