<?php
session_start();
$current_user_id = $_SESSION['user_id'] ?? 0;

$room_id = $_GET['id'] ?? 0;

// Check if current user is admin of the room
$is_room_admin = false;

if ($room_id > 0 && $current_user_id > 0) {
    include 'C:\xampp\htdocs\FilmAura\user\connection.php';

    $stmt = $conn->prepare("SELECT room_admin FROM community_rooms WHERE room_id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $stmt->bind_result($room_admin);
    $stmt->fetch();
    $stmt->close();

    if ($room_admin == $current_user_id) {
        $is_room_admin = true;
    }
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FILMAURA Chatroom</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="stylesuser.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.app {
    width: 95%;
    max-width: 900px;
    height: 85vh;
    background: white;
    border-radius: 15px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.header {
    background: linear-gradient(135deg, var(--hover-color) 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-size: 24px;
    font-weight: bold;
    letter-spacing: 2px;
}

.room-info {
    font-size: 12px;
    opacity: 0.8;
}

#exit,
#toggle-members,
#delete-room {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 20px;
    cursor: pointer;
    transition: background 0.3s;
    margin-left: 10px;
}

#exit:hover,
#toggle-members:hover {
    background: rgba(255, 255, 255, 0.3);
}

.main-content {
    display: flex;
    flex: 1;
    overflow: hidden;
}

.chat-section {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.members-section {
    width: 300px;
    background: var(--container-color);
    color: var(--main-color);
    border-left: 1px solid #858585ff;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s ease;
}

.members-section.hidden {
    transform: translateX(100%);
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    z-index: 10;
}

.members-header {
    background: var(--hover-color);
    color: white;
    padding: 15px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.member-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 12px;
}

#member-list {
    flex: 1;
    overflow-y: auto;
    padding: 0;
    list-style: none;
}

.member-item {
    padding: 12px 15px;
    border-bottom: 1px solid #8a8a8aff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: background 0.2s;
}

.member-item:hover {
    background: var(--hover-color);
    color: var(--text-color);
}

.member-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.member-name {
    font-weight: 500;
}

.admin-crown {
    color: #ffd700;
    font-size: 16px;
}

.online-dot {
    width: 8px;
    height: 8px;
    background: #4CAF50;
    border-radius: 50%;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
    100% {
        opacity: 1;
    }
}

.member-actions {
    display: flex;
    gap: 5px;
}

.kick-btn,
.ban-btn {
    padding: 4px 8px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 11px;
    font-weight: 500;
    transition: opacity 0.2s;
}

.kick-btn {
    background: #ff9800;
    color: white;
}

.kick-btn:hover {
    opacity: 0.8;
}

.ban-btn {
    background: #f44336;
    color: white;
}

.ban-btn:hover {
    opacity: 0.8;
}

#chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #f8f9fa;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.message {
    display: flex;
    flex-direction: column;
    max-width: 70%;
    padding: 12px 16px;
    border-radius: 18px;
    word-wrap: break-word;
    animation: slideIn 0.3s ease;
    position: relative;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.my-message {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    align-self: flex-end;
    text-align: right;
    border-bottom-right-radius: 4px;
}

.other-message {
    background: white;
    color: #333;
    align-self: flex-start;
    text-align: left;
    border: 1px solid #e0e0e0;
    border-bottom-left-radius: 4px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.name {
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.my-message .name {
    color: rgba(255, 255, 255, 0.8);
    justify-content: flex-end;
}

.other-message .name {
    color: #667eea;
}

.text {
    font-size: 14px;
    line-height: 1.4;
    margin-bottom: 4px;
}

.time {
    font-size: 10px;
    opacity: 0.7;
}

.typebox {
    padding: 20px;
    background: white;
    border-top: 1px solid #e0e0e0;
    display: flex;
    gap: 10px;
}

#message-input {
    flex: 1;
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 25px;
    outline: none;
    font-size: 14px;
    transition: border-color 0.3s;
}

#message-input:focus {
    border-color: #667eea;
}

#send-message {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: bold;
    transition: transform 0.1s;
}

#send-message:hover {
    transform: scale(1.05);
}

.system-message {
    text-align: center;
    color: #666;
    font-size: 12px;
    font-style: italic;
    margin: 10px 0;
    padding: 8px;
    background: rgba(102, 126, 234, 0.1);
    border-radius: 15px;
    align-self: center;
    max-width: 90%;
}

</style>
</head>
<body>
<div class="app">
    <div class="header">
        <div class="logo">FILMAURA</div>
        <div class="room-info">Room #<span id="room-number">---</span></div>
        <div>
    <button id="toggle-members"><i class="bi bi-people"></i> Members</button>
    <button id="exit">Exit</button>

    <?php if ($is_room_admin): ?>
        <button id="delete-room"  style="background:#e63946; margin-left:10px; color:white;">
            <i class="bi bi-trash"></i> Delete
        </button>
    <?php endif; ?>
</div>

    </div>
    <div class="main-content">
        <div class="chat-section">
            <div id="chat-messages"></div>
            <div class="typebox">
                <input type="text" id="message-input" placeholder="Type a message...">
                <button id="send-message" type="button">Send</button>
            </div>
        </div>
        <div class="members-section hidden" id="members-section">
            <div class="members-header">
                <span><i class="bi bi-people-fill"></i> Members</span>
                <span class="member-count" id="member-count">0</span>
            </div>
            <ul id="member-list"></ul>
        </div>
    </div>
</div>

<script>
const CURRENT_USER_ID = <?= json_encode($current_user_id) ?>;

class FilmauraChat {
    constructor() {
        this.chatMessages = document.getElementById("chat-messages");
        this.messageInput = document.getElementById("message-input");
        this.sendButton = document.getElementById("send-message");
        this.memberList = document.getElementById("member-list");
        this.memberCount = document.getElementById("member-count");
        this.membersSection = document.getElementById("members-section");
        this.toggleMembersBtn = document.getElementById("toggle-members");
        this.roomNumber = document.getElementById("room-number");

        this.room_id = new URLSearchParams(window.location.search).get("id");
        this.roomNumber.textContent = this.room_id || "Unknown";

        this.lastMessageId = 0;
        this.previousMembersJSON = '[]';
        this.renderedMessageIds = new Set();
        this.currentUserIsAdmin = false;

        this.initializeEventListeners();
        this.startPolling();
        this.fetchMessages();
        this.fetchMembers();
    }

    initializeEventListeners() {
        this.sendButton.addEventListener("click", () => this.sendMessage());
        this.messageInput.addEventListener("keypress", e => { if(e.key==="Enter") this.sendMessage(); });
        this.toggleMembersBtn.addEventListener("click", () => this.membersSection.classList.toggle("hidden"));
        document.getElementById("exit").addEventListener("click", () => {
            if(confirm("Leave this chatroom?")) window.location.href = "index.php";
        });
    }

    async fetchMessages() {
        try {
            const response = await fetch(`fetch_messages.php?room_id=${this.room_id}&last_id=${this.lastMessageId}&t=${Date.now()}`);
            const data = await response.json();

            data.forEach(msg => {
                if(!this.renderedMessageIds.has(msg.id)){
                    this.addMessageToUI(msg);
                    this.renderedMessageIds.add(msg.id);
                    this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                }
            });
        } catch(err) { console.error("Error fetching messages:", err); }
    }

    addMessageToUI(msg){
        const div = document.createElement("div");
        div.className = (msg.user_id==CURRENT_USER_ID)?"message my-message":"message other-message";
        div.setAttribute('data-message-id', msg.id);
        div.innerHTML = `
            <div class="name">${this.escapeHtml(msg.username)}</div>
            <div class="text">${this.escapeHtml(msg.message)}</div>
            <div class="time">${new Date(msg.created_at).toLocaleTimeString()}</div>`;
        this.chatMessages.appendChild(div);
        this.scrollToBottom();
    }

    async fetchMembers() {
        try {
            const response = await fetch(`fetch_members.php?room_id=${this.room_id}&t=${Date.now()}`);
            const data = await response.json();
            
            const members = data.members || [];
            this.currentUserIsAdmin = data.current_user_is_admin || false;

            const currentMembersJSON = JSON.stringify(members);
            if(currentMembersJSON !== this.previousMembersJSON){
                this.previousMembersJSON = currentMembersJSON;
                this.memberList.innerHTML = '';

                members.forEach(member => {
                    const li = document.createElement('li');
                    li.className = 'member-item';
                    let adminBadge = member.is_admin ? ' <i class="bi bi-gem admin-crown"></i>' : '';
                    let actions = '';

                    if(this.currentUserIsAdmin && member.user_id != CURRENT_USER_ID){
                        actions = `
                            <div class="member-actions">
                                <button class="kick-btn" onclick="chat.kickUser(${member.user_id}, '${member.username}')">Kick</button>
                                <button class="ban-btn" onclick="chat.banUser(${member.user_id}, '${member.username}')">Ban</button>
                            </div>`;
                    }

                    li.innerHTML = `<div class="member-info"><span class="member-name">${this.escapeHtml(member.username)}</span>${adminBadge}</div>${actions}`;
                    this.memberList.appendChild(li);
                });

                this.memberCount.textContent = members.length;
            }

        } catch(err){ console.error("Error fetching members:", err); }
    }

    async sendMessage() {
        const message = this.messageInput.value.trim();
        if(!message) return;

        this.sendButton.disabled = true;
        try {
            const response = await fetch("send_message.php", {
                method: "POST",
                headers: {"Content-Type": "application/x-www-form-urlencoded"},
                body: `message=${encodeURIComponent(message)}&room_id=${this.room_id}`
            });
            const result = await response.json();
            if(result.status === "success"){
                const msg = result.message;
                if(!this.renderedMessageIds.has(msg.message_id)){
                    this.lastMessageId = Math.max(this.lastMessageId, msg.message_id);
                    this.addMessageToUI({
                        id: msg.message_id,
                        user_id: msg.user_id,
                        username: msg.username,
                        message: msg.message,
                        created_at: msg.created_at
                    });
                    this.renderedMessageIds.add(msg.message_id);
                }
                this.messageInput.value = "";
            }
        } catch(err){ console.error("Error sending message:", err); }
        finally{ this.sendButton.disabled = false; }
    }

    scrollToBottom(){ this.chatMessages.scrollTop = this.chatMessages.scrollHeight; }
    startPolling(){ setInterval(() => { this.fetchMessages(); this.fetchMembers(); }, 4000); }
    escapeHtml(text){ const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }

    async kickUser(userId, username){
        if(!confirm(`Kick ${username} from the chatroom?`)) return;
        try {
            const res = await fetch('admin_actions.php',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`action=kick&user_id=${userId}&room_id=${this.room_id}`
            });
            const result = await res.json();
            if(result.status==='success'){ this.addSystemMessage(`${username} has been kicked.`); this.fetchMembers(); }
            else alert('Failed: ' + (result.message || 'Unknown error'));
        } catch(err){ console.error(err); alert('Error kicking user'); }
    }

    async banUser(userId, username){
        if(!confirm(`Ban ${username}? They will not be able to rejoin.`)) return;
        try {
            const res = await fetch('admin_actions.php',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`action=ban&user_id=${userId}&room_id=${this.room_id}`
            });
            const result = await res.json();
            if(result.status==='success'){ this.addSystemMessage(`${username} has been banned.`); this.fetchMembers(); }
            else alert('Failed: ' + (result.message || 'Unknown error'));
        } catch(err){ console.error(err); alert('Error banning user'); }
    }

    addSystemMessage(text){
        const div = document.createElement("div");
        div.className = "system-message";
        div.textContent = text;
        this.chatMessages.appendChild(div);
        this.scrollToBottom();
    }
}

const chat = new FilmauraChat();
document.getElementById('message-input').focus();


const deleteRoomBtn = document.getElementById("delete-room");

if (deleteRoomBtn) {
    deleteRoomBtn.addEventListener("click", async () => {
        if (!confirm("Are you sure you want to delete this room permanently?")) return;

        try {
            const response = await fetch("delete_room.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `room_id=${chat.room_id}`
            });

            const result = await response.json();

            if (result.status === "success") {
                alert("Room deleted successfully.");
                window.location.href = "community.php";
            } else {
                alert("Failed: " + (result.message || "Unknown error"));
            }
        } catch (err) {
            alert("Error deleting room.");
            console.error(err);
        }
    });
}

</script>

</body>
</html>