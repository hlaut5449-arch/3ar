<?php
// index.php - FIXED SEARCH FOR REGISTERED USERS
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>3AR Chat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        wa: {
                            light: '#00a884', primary: '#008069', dark: '#005c4b', bg: '#0b141a',
                            bg_panel: '#111b21', bg_input: '#1f2c34', border: '#222d34',
                            text: '#e9edef', text_muted: '#8696a0', bubble_in: '#202c33', bubble_out: '#005c4b'
                        }
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #0b141a; color: #e9edef; overscroll-behavior: none; }
        ::-webkit-scrollbar { width: 0; background: transparent; }
        .bubble-in { background-color: #202c33; border-radius: 0 8px 8px 8px; position: relative; }
        .bubble-in::before { content: ''; position: absolute; top: 0; left: -6px; width: 0; height: 0; border-width: 6px; border-style: solid; border-color: #202c33 transparent transparent transparent; }
        .bubble-out { background-color: #005c4b; border-radius: 8px 0 8px 8px; position: relative; }
        .bubble-out::before { content: ''; position: absolute; top: 0; right: -6px; width: 0; height: 0; border-width: 6px; border-style: solid; border-color: #005c4b transparent transparent transparent; }
        .date-chip { background-color: #182229; padding: 5px 12px; border-radius: 8px; font-size: 12px; color: #d1d7db; margin: 10px 0; }
        .safe-top { padding-top: env(safe-area-inset-top, 0px); }
        .safe-bottom-slim { padding-bottom: max(env(safe-area-inset-bottom, 0px), 4px); }
        .page { opacity: 0; transform: translateY(20px); transition: all 0.3s; display: none; }
        .page.active { opacity: 1; transform: translateY(0); display: flex; }
        .modal-overlay { background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); }
        .panel { transition: transform 0.3s ease-in-out; position: absolute; top: 0; left: 0; right: 0; bottom: 0; }
        #sidebar { transform: translateX(0); z-index: 10; }
        #chat-area { transform: translateX(100%); z-index: 20; background-color: #0b141a; }
        .chat-open #sidebar { transform: translateX(-100%); pointer-events: none; }
        .chat-open #chat-area { transform: translateX(0); pointer-events: auto; }
        
        /* Ensure search results are visible */
        .search-results-panel { position: absolute; left: 0; right: 0; top: 100%; z-index: 40; background: #111b21; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px; max-height: 70vh; overflow-y: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    </style>
</head>
<body class="bg-wa-bg">

    <div id="splash-screen" class="fixed inset-0 bg-wa-bg flex items-center justify-center z-[100]">
        <div class="text-center splash-animate">
            <svg width="80" height="80" viewBox="0 0 100 100" fill="none" class="mx-auto mb-4">
                <circle cx="50" cy="50" r="45" fill="#00a884" opacity="0.1"/>
                <path d="M50 20C33.4 20 20 33.4 20 50C20 56.4 22.1 62.4 25.8 67.2L22 78L33.2 74.4C37.8 77.6 43.6 79.5 50 79.5C66.6 79.5 80 66.1 80 49.5C80 32.9 66.6 20 50 20Z" fill="#00a884"/>
            </svg>
            <h1 class="text-wa-light text-xl font-bold">3AR CHAT</h1>
        </div>
    </div>

    <div id="toast" class="fixed bottom-20 left-1/2 -translate-x-1/2 px-4 py-2 bg-wa-bg_panel border border-wa-border rounded-lg shadow-lg transform translate-y-20 opacity-0 transition-all duration-300 z-[60]"><p id="toast-text" class="text-sm text-wa-text"></p></div>
    <audio id="notification-sound"><source src="data:audio/mp3;base64,SUQzBAAAAAAAI1RTU0UAAAAPAAADTGF2ZjU4Ljc2LjEwMAAAAAAAAAAAAAAA//tQAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAWGluZwAAAA8AAAACAAABhgC7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7//////////////////////////////////////////////////////////////////8AAAAATGF2YzU4LjEzAAAAAAAAAAAAAAAAJAAAAAAAAAAAAYYNFCCtAAAAAAD/+1DEAAAFoANoAAAAACKgA1AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAP/7UMQeAAi0A2gAAAAAAACAAwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD/+1DEQAAAAAH/AAAAAAAANIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA" type="audio/mp3"></audio>

    <div id="app-main" class="h-screen w-full overflow-hidden relative opacity-0 transition-opacity duration-500">
        
        <!-- AUTH -->
        <div id="auth-container" class="absolute inset-0 flex items-center justify-center p-6 bg-wa-bg z-10">
            <div id="login-page" class="page active w-full max-w-sm">
                <div class="text-center mb-8">
                    <div class="w-28 h-28 mx-auto mb-5 rounded-full bg-wa-bg_input flex items-center justify-center"><svg class="w-14 h-14 text-wa-light" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div>
                    <h1 class="text-3xl font-bold text-wa-text">Selamat Datang</h1>
                </div>
                <form id="login-form" class="space-y-5">
                    <input type="text" name="login" required class="w-full px-5 py-4 rounded-xl bg-wa-bg_input text-lg text-wa-text placeholder-wa-text_muted focus:outline-none" placeholder="Username / Email">
                    <input type="password" name="password" required class="w-full px-5 py-4 rounded-xl bg-wa-bg_input text-lg text-wa-text placeholder-wa-text_muted focus:outline-none" placeholder="Password">
                    <button type="submit" class="w-full py-4 bg-wa-light rounded-xl font-semibold text-wa-dark text-lg mt-2">Masuk</button>
                </form>
                <p class="text-center text-wa-text_muted text-base mt-8">Belum punya akun? <button onclick="document.getElementById('login-page').classList.remove('active'); document.getElementById('register-page').classList.add('active');" class="text-wa-light font-semibold">Daftar</button></p>
            </div>
            <div id="register-page" class="page w-full max-w-sm">
                 <div class="text-center mb-6"><h1 class="text-2xl font-bold text-wa-text">Buat Akun Baru</h1></div>
                 <form id="register-form" class="space-y-4" enctype="multipart/form-data">
                     <div class="flex justify-center"><label class="cursor-pointer"><input type="file" name="avatar" accept="image/*" class="hidden" id="avatar-input"><div id="avatar-preview" class="w-24 h-24 rounded-full bg-wa-bg_input border-2 border-dashed border-wa-border flex items-center justify-center overflow-hidden"><svg class="w-10 h-10 text-wa-text_muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg></div></label></div>
                     <input type="text" name="username" required class="w-full px-5 py-4 rounded-xl bg-wa-bg_input text-lg text-wa-text placeholder-wa-text_muted focus:outline-none" placeholder="Username">
                     <input type="email" name="email" required class="w-full px-5 py-4 rounded-xl bg-wa-bg_input text-lg text-wa-text placeholder-wa-text_muted focus:outline-none" placeholder="Email">
                     <input type="password" name="password" required class="w-full px-5 py-4 rounded-xl bg-wa-bg_input text-lg text-wa-text placeholder-wa-text_muted focus:outline-none" placeholder="Password">
                     <button type="submit" class="w-full py-4 bg-wa-light rounded-xl font-semibold text-wa-dark text-lg">Daftar</button>
                 </form>
                 <p class="text-center text-wa-text_muted text-base mt-5">Sudah punya akun? <button onclick="document.getElementById('register-page').classList.remove('active'); document.getElementById('login-page').classList.add('active');" class="text-wa-light font-semibold">Masuk</button></p>
            </div>
        </div>

        <!-- APP -->
        <div id="app-container" class="hidden h-full w-full relative overflow-hidden">
            <div id="sidebar" class="panel w-full flex flex-col bg-wa-bg_panel">
                <div class="bg-wa-bg_panel px-4 py-3 safe-top border-b border-wa-border relative z-20">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                             <div class="w-12 h-12 rounded-full bg-wa-bg_input flex items-center justify-center cursor-pointer" onclick="openProfileModal()"><svg class="w-7 h-7 text-wa-text_muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div>
                        </div>
                        <div class="flex gap-5">
                            <button onclick="openStoryModal()" class="text-wa-text_muted hover:text-wa-light p-1"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg></button>
                            <button onclick="logout()" class="text-wa-text_muted hover:text-wa-light p-1"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg></button>
                        </div>
                    </div>
                    
                    <!-- SEARCH INPUT -->
                    <div class="relative">
                        <svg class="w-5 h-5 absolute left-4 top-1/2 -translate-y-1/2 text-wa-text_muted z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" id="search-input" class="w-full bg-wa-bg_input rounded-xl py-3 pl-12 pr-4 text-base text-wa-text placeholder-wa-text_muted focus:outline-none relative z-0" placeholder="Cari user/email..." oninput="searchUsers(this.value)">
                        
                        <!-- SEARCH RESULTS CONTAINER -->
                        <div id="search-results" class="search-results-panel hidden"></div>
                    </div>
                    
                </div>
                <div class="p-3 border-b border-wa-border flex gap-4 overflow-x-auto bg-wa-bg_panel">
                     <div class="flex-shrink-0 flex flex-col items-center"><div onclick="openStoryModal()" class="w-16 h-16 rounded-full border-2 border-dashed border-wa-border flex items-center justify-center cursor-pointer hover:border-wa-light transition-colors"><svg class="w-7 h-7 text-wa-light" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg></div><span class="text-xs text-wa-text_muted mt-1.5">Status</span></div>
                    <div id="stories-container" class="flex gap-4"></div>
                </div>
                <div id="contacts-list" class="flex-1 overflow-y-auto"></div>
            </div>

            <div id="chat-area" class="panel flex flex-col bg-wa-bg">
                <div id="empty-chat" class="flex-1 flex flex-col items-center justify-center bg-[#222e35]"><div class="text-center px-8"><h2 class="text-3xl text-wa-text font-light mb-3">3AR Chat</h2><p class="text-wa-text_muted text-lg">Pilih chat untuk mulai.</p></div></div>
                <div id="active-chat" class="hidden flex-1 flex-col h-full">
                    <div class="bg-wa-bg_panel px-3 py-2 flex items-center gap-2 border-b border-wa-border shadow-wa safe-top z-10">
                        <button onclick="closeChat()" class="p-1 text-wa-text_muted"><svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg></button>
                        <div id="chat-avatar" class="w-10 h-10 rounded-full cursor-pointer bg-wa-bg_input flex items-center justify-center overflow-hidden flex-shrink-0"><span class="font-bold text-wa-light text-lg">?</span></div>
                        <div class="flex-1 cursor-pointer"><h3 id="chat-name" class="font-semibold text-wa-text text-lg leading-tight">Username</h3><p id="chat-status" class="text-xs text-wa-light">Online</p></div>
                        <div class="flex items-center gap-3 text-wa-text_muted">
                            <button onclick="attachFile()" class="hover:text-wa-light p-1"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg></button>
                            <button onclick="confirmDeleteChat()" class="hover:text-red-500 p-1"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                        </div>
                    </div>
                    <div id="messages-container" class="flex-1 overflow-y-auto px-3 py-2 space-y-1.5 bg-[#0b141a] relative"></div>
                    <div id="file-preview-container" class="hidden px-3 py-1.5 bg-wa-bg_panel border-t border-wa-border"><div class="flex items-center gap-2 bg-wa-bg_input rounded-xl p-2 text-wa-text_muted text-sm"><svg class="w-5 h-5 text-wa-light flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><span id="file-preview-name" class="truncate flex-1">File name</span><button onclick="clearFilePreview()" class="p-1 hover:bg-wa-border rounded-full"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg></button></div></div>
                    <div class="bg-wa-bg_panel px-2 py-1.5 flex items-end gap-1.5 safe-bottom-slim">
                        <button onclick="toggleEmojiPicker()" class="p-1.5 text-wa-text_muted hover:text-wa-light flex-shrink-0"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></button>
                        <div class="flex-1 bg-wa-bg_input rounded-full flex items-end py-0.5 px-2 relative">
                            <button onclick="attachFile()" class="p-1.5 text-wa-text_muted hover:text-wa-light flex-shrink-0"><svg class="w-5 h-5 transform rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg></button>
                            <input type="file" id="file-input" class="hidden" onchange="handleFileSelect(event)">
                            <textarea id="message-input" rows="1" class="flex-1 bg-transparent text-wa-text text-base resize-none focus:outline-none max-h-24 leading-6 py-1.5 px-1 placeholder-wa-text_muted" placeholder="Pesan" onkeydown="handleMessageKeydown(event)" oninput="autoResize(this); toggleSendButton()"></textarea>
                        </div>
                        <button id="action-btn" onclick="handleAction()" class="p-2 bg-wa-light rounded-full text-wa-bg flex-shrink-0 hover:bg-wa-primary transition-colors">
                            <svg id="mic-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                            <svg id="send-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals & Scripts -->
    <div id="story-modal" class="fixed inset-0 z-50 hidden bg-black flex items-center justify-center"><div class="absolute inset-0 bg-black" onclick="closeStoryModal()"></div><div class="relative w-full h-full flex flex-col"><div id="story-progress" class="absolute top-0 left-0 right-0 flex gap-1 p-2 z-20"></div><div class="absolute top-4 left-0 right-0 flex items-center justify-between px-4 z-20 safe-top"><div class="flex items-center gap-3"><div id="story-user-avatar" class="w-10 h-10 rounded-full overflow-hidden"><img src="" alt=""></div><div><p id="story-username" class="text-white text-base font-semibold">Username</p><p id="story-time" class="text-gray-300 text-xs">1h</p></div></div><button onclick="closeStoryModal()" class="text-white p-1"><svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button></div><div id="story-content" class="flex-1 flex items-center justify-center bg-black"></div><button onclick="prevStory()" class="absolute left-0 top-0 bottom-0 w-1/3 z-10"></button><button onclick="nextStory()" class="absolute right-0 top-0 bottom-0 w-1/3 z-10"></button></div></div>
    <div id="create-story-modal" class="fixed inset-0 z-50 hidden modal-overlay flex items-center justify-center p-4"><div class="bg-wa-bg_panel rounded-2xl p-6 w-full max-w-sm shadow-2xl"><h3 class="text-xl font-semibold text-wa-text mb-4">Buat Story</h3><form id="story-form" class="space-y-4"><div class="flex gap-2 p-1 bg-wa-bg_input rounded-xl"><button type="button" onclick="setStoryType('image')" id="btn-type-image" class="flex-1 py-2 rounded-lg text-sm font-medium bg-wa-light text-wa-dark">Media</button><button type="button" onclick="setStoryType('text')" id="btn-type-text" class="flex-1 py-2 rounded-lg text-sm font-medium text-wa-text_muted">Teks</button></div><div id="story-media-area" class="bg-wa-bg_input rounded-xl p-6 text-center cursor-pointer border border-wa-border hover:border-wa-light" onclick="document.getElementById('story-file-input').click()"><input type="file" id="story-file-input" class="hidden" accept="image/*,video/*" onchange="handleStoryFile(event)"><svg class="w-10 h-10 mx-auto text-wa-text_muted mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><p class="text-sm text-wa-text_muted">Klik untuk upload</p></div><div id="story-text-area" class="hidden"><textarea id="story-text-content" class="w-full p-3 rounded-xl bg-wa-bg_input text-wa-text text-base border-none focus:outline-none" rows="3" placeholder="Tulis ceritamu..."></textarea><div class="flex gap-3 mt-3"><span class="text-sm text-wa-text_muted">Warna:</span><input type="color" id="story-bg-color" value="#1a1a2e" class="w-8 h-8 rounded cursor-pointer bg-transparent"><input type="color" id="story-text-color" value="#ffffff" class="w-8 h-8 rounded cursor-pointer bg-transparent"></div></div><input type="text" id="story-caption-input" class="w-full p-3 rounded-xl bg-wa-bg_input text-wa-text text-base border border-wa-border focus:border-wa-light outline-none" placeholder="Caption..."><div class="flex gap-3 pt-2"><button type="button" onclick="closeCreateStoryModal()" class="flex-1 py-3 rounded-xl border border-wa-border text-wa-text_muted text-base">Batal</button><button type="button" onclick="createStory()" class="flex-1 py-3 rounded-xl bg-wa-light text-wa-dark font-semibold text-base">Post</button></div></form></div></div>
    <div id="profile-modal" class="fixed inset-0 z-50 hidden modal-overlay flex items-center justify-center p-4"><div class="bg-wa-bg_panel rounded-2xl p-6 w-full max-w-sm shadow-2xl"><h3 class="text-xl font-semibold text-wa-text mb-4">Edit Profil</h3><form id="profile-form" class="space-y-4"><div class="flex justify-center"><label class="cursor-pointer"><input type="file" name="avatar" accept="image/*" class="hidden" id="profile-avatar-input"><div id="profile-avatar-preview" class="w-24 h-24 rounded-full overflow-hidden border-2 border-wa-border"><img id="profile-avatar-img" src="" alt=""></div></label></div><input type="text" name="username" id="profile-username" required class="w-full p-3 rounded-xl bg-wa-bg_input text-wa-text text-base border border-wa-border focus:border-wa-light outline-none"><textarea name="bio" id="profile-bio" rows="2" class="w-full p-3 rounded-xl bg-wa-bg_input text-wa-text text-base border border-wa-border focus:border-wa-light outline-none resize-none" placeholder="Bio..."></textarea><div class="flex gap-3 pt-2"><button type="button" onclick="closeProfileModal()" class="flex-1 py-3 rounded-xl border border-wa-border text-wa-text_muted text-base">Batal</button><button type="submit" class="flex-1 py-3 rounded-xl bg-wa-light text-wa-dark font-semibold text-base">Simpan</button></div></form></div></div>
    <audio id="voice-player" class="hidden"></audio>

    <script>
        // ==================== GLOBAL STATE ====================
        let currentUser = null; let currentContact = null; let messages = []; let contacts = []; let stories = []; let currentStoryIndex = 0; let currentStoryUserIndex = 0; let storyProgressInterval = null; let selectedFile = null; let mediaRecorder = null; let audioChunks = []; let recordingStartTime = 0; let currentStoryType = 'image'; let selectedStoryFile = null; let pollTimeout = null; let prevUnreadCounts = {}; let originalTitle = "3AR Chat";

        // ==================== INITIALIZATION ====================
        document.addEventListener('DOMContentLoaded', () => { checkAuth(); initForms(); setTimeout(() => { document.getElementById('splash-screen').style.display = 'none'; document.getElementById('app-main').classList.remove('opacity-0'); }, 2500); });
        function initForms() {
            document.getElementById('login-form').addEventListener('submit', async (e) => { e.preventDefault; const formData = new FormData(e.target); await login(formData.get('login'), formData.get('password')); });
            document.getElementById('register-form').addEventListener('submit', async (e) => { e.preventDefault(); await register(new FormData(e.target)); });
            document.getElementById('profile-form').addEventListener('submit', async (e) => { e.preventDefault(); await updateProfile(new FormData(e.target)); });
            document.getElementById('avatar-input').addEventListener('change', (e) => { previewAvatar(e.target.files[0], 'avatar-preview'); });
        }

        // ==================== API HELPER ====================
        async function apiRequest(action, method = 'GET', data = null, isFormData = false) {
            const url = `api.php?action=${action}`;
            const options = { method, credentials: 'same-origin' };
            if (method === 'POST' && data) { if (isFormData) options.body = data; else { options.headers = { 'Content-Type': 'application/json' }; options.body = JSON.stringify(data); } }
            try { const response = await fetch(url, options); const text = await response.text(); try { return JSON.parse(text); } catch (err) { console.error("Server Error Raw:", text); return { success: false, message: "Server error." }; } }
            catch (err) { return { success: false, message: "Tidak dapat terhubung ke server." }; }
        }

        // ==================== AUTH FUNCTIONS ====================
        async function checkAuth() { const res = await apiRequest('check-auth'); if (res.success) { currentUser = res.data; showApp(); } }
        async function login(login, password) { const res = await apiRequest('login', 'POST', { login, password }); if (res.success) { currentUser = res.data; showToast('Hai, ' + currentUser.username + '!'); showApp(); } else showToast(res.message); }
        async function register(formData) { const res = await apiRequest('register', 'POST', formData, true); if (res.success) { currentUser = res.data; showToast('Akun dibuat!'); showApp(); } else showToast(res.message); }
        async function logout() { await apiRequest('logout'); currentUser = null; showAuth(); showToast('Berhasil keluar'); }

        // ==================== UI HELPERS ====================
        function showAuth() { document.getElementById('auth-container').classList.remove('hidden'); document.getElementById('auth-container').classList.add('flex'); document.getElementById('app-container').classList.add('hidden'); if (pollTimeout) clearTimeout(pollTimeout); }
        function showApp() { document.getElementById('auth-container').classList.add('hidden'); document.getElementById('app-container').classList.remove('hidden'); loadContacts(); loadStories(); startPolling(); requestNotificationPermission(); }
        function showToast(msg) { const toast = document.getElementById('toast'); document.getElementById('toast-text').textContent = msg; toast.classList.remove('translate-y-20', 'opacity-0'); setTimeout(() => toast.classList.add('translate-y-20', 'opacity-0'), 3000); }
        function previewAvatar(file, targetId) { if (!file) return; const reader = new FileReader(); reader.onload = (e) => { const target = document.getElementById(targetId); if (target.tagName === 'IMG') target.src = e.target.result; else target.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`; }; reader.readAsDataURL(file); }

        // ==================== INPUT LOGIC ====================
        function toggleSendButton() { const input = document.getElementById('message-input'); const micIcon = document.getElementById('mic-icon'); const sendIcon = document.getElementById('send-icon'); if (input.value.trim() !== "" || selectedFile) { micIcon.classList.add('hidden'); sendIcon.classList.remove('hidden'); } else { micIcon.classList.remove('hidden'); sendIcon.classList.add('hidden'); } }
        function handleAction() { const input = document.getElementById('message-input'); if (input.value.trim() !== "" || selectedFile) { sendMessage(); } else { showToast("Tekan lama untuk rekam suara"); } }

        // ==================== NOTIFICATION LOGIC ====================
        function requestNotificationPermission() { if (!("Notification" in window)) return; if (Notification.permission === "default") Notification.requestPermission(); }
        function showDesktopNotification(title, body, icon) { if (Notification.permission === "granted") { new Notification(title, { body: body, icon: icon }); } }
        function playNotificationSound() { const sound = document.getElementById('notification-sound'); sound.currentTime = 0; sound.play().catch(e => {}); }
        function updateTabTitle(unreadCount) { document.title = unreadCount > 0 ? `(${unreadCount}) 3AR Chat` : originalTitle; }

        // ==================== CONTACTS & CHAT ====================
        async function loadContacts() {
            const res = await apiRequest('get-contacts');
            if (res.success) { 
                const newContacts = res.data; let totalUnread = 0; let hasChanges = false;
                if (contacts.length !== newContacts.length) hasChanges = true;
                else { for(let i=0; i<newContacts.length; i++) { const c = contacts.find(x => x.id === newContacts[i].id); if (!c || c.unread_count !== newContacts[i].unread_count || c.last_message !== newContacts[i].last_message || c.status !== newContacts[i].status) { hasChanges = true; break; } } }
                newContacts.forEach(c => { totalUnread += c.unread_count; if (c.unread_count > 0 && (prevUnreadCounts[c.id] || 0) < c.unread_count && currentContact?.id !== c.id) { playNotificationSound(); showDesktopNotification(c.username, c.last_message || "Pesan baru", c.avatar ? `upload/${c.avatar}` : null); } });
                updateTabTitle(totalUnread); prevUnreadCounts = newContacts.reduce((acc, c) => { acc[c.id] = c.unread_count; return acc; }, {}); if (hasChanges) { contacts = newContacts; renderContacts(); } }
        }

        function renderContacts() {
            const container = document.getElementById('contacts-list');
            if (contacts.length === 0) { container.innerHTML = `<div class="flex flex-col items-center justify-center h-full p-8 text-center"><p class="text-wa-text_muted text-lg">Belum ada chat.</p></div>`; return; }
            container.innerHTML = contacts.map(contact => {
                const isUnread = contact.unread_count > 0;
                const isActive = currentContact?.id === contact.id;
                return `
                <div onclick="openChat(${contact.id})" class="flex items-center px-4 py-3 cursor-pointer hover:bg-wa-bg_input transition-colors ${isActive ? 'bg-wa-bg_input' : ''} border-b border-wa-border border-opacity-50">
                    <div class="w-14 h-14 rounded-full overflow-hidden mr-4 flex-shrink-0 bg-wa-bg_input flex items-center justify-center">${contact.avatar ? `<img src="upload/${contact.avatar}" class="w-full h-full object-cover">` : `<span class="text-wa-text_muted text-xl font-medium">${contact.username.charAt(0).toUpperCase()}</span>`}</div>
                    <div class="flex-1 min-w-0 py-1">
                        <div class="flex justify-between items-center mb-1"><h4 class="font-semibold text-wa-text truncate text-lg">${contact.username}</h4><span class="text-sm ${isUnread ? 'text-wa-light font-semibold' : 'text-wa-text_muted'}">${formatTimeShort(contact.last_message_at)}</span></div>
                        <div class="flex justify-between items-end"><p class="text-base truncate ${isUnread ? 'text-wa-text font-semibold' : 'text-wa-text_muted'} pr-2">${contact.last_message || 'Klik untuk memulai chat'}</p>${isUnread ? `<span class="bg-wa-light text-wa-bg text-sm rounded-full min-w-[24px] h-6 flex items-center justify-center px-1.5 font-bold">${contact.unread_count}</span>` : ''}</div>
                    </div>
                </div>`;
            }).join('');
        }

        // ==================== SEARCH LOGIC (FIXED FOR REGISTERED USERS) ====================
        async function searchUsers(query) {
            const resultsContainer = document.getElementById('search-results');
            
            // Hide if empty
            if (query.length < 1) { 
                resultsContainer.classList.add('hidden'); 
                return; 
            }

            // Show Loading
            resultsContainer.innerHTML = '<div class="p-4 text-center text-wa-text_muted text-base"><svg class="animate-spin h-5 w-5 mx-auto mb-2" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><p>Mencari user terdaftar...</p></div>';
            resultsContainer.classList.remove('hidden');

            // API Call
            const res = await apiRequest(`search-users&q=${encodeURIComponent(query)}`);
            
            if (res.success && res.data.length > 0) {
                resultsContainer.innerHTML = res.data.map(user => `
                    <div onclick="startNewChat(${user.id})" class="flex items-center gap-3 p-3 cursor-pointer hover:bg-wa-bg_input border-b border-wa-border">
                        <div class="w-12 h-12 rounded-full bg-wa-bg_input flex items-center justify-center flex-shrink-0 overflow-hidden">
                            ${user.avatar ? `<img src="upload/${user.avatar}" class="w-full h-full object-cover">` : `<span class="text-wa-text_muted text-lg font-medium">${user.username.charAt(0).toUpperCase()}</span>`}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-wa-text text-lg font-medium">${user.username}</p>
                            <p class="text-wa-text_muted text-sm">${user.status === 'online' ? 'Online' : 'User Terdaftar'}</p>
                        </div>
                    </div>
                `).join('');
            } else {
                resultsContainer.innerHTML = '<p class="p-4 text-center text-wa-text_muted text-base">User tidak ditemukan</p>';
            }
        }

        // Robust startNewChat
        async function startNewChat(userId) {
            document.getElementById('search-input').value = '';
            document.getElementById('search-results').classList.add('hidden');
            
            let contact = contacts.find(c => c.id === userId);
            if (!contact) {
                // Fetch user data from server because it's not in local list
                const res = await apiRequest(`get-user&id=${userId}`);
                if (res.success) {
                    contact = res.data;
                    contacts.unshift(contact);
                    renderContacts();
                } else {
                    showToast('User tidak ditemukan');
                    return;
                }
            }
            openChat(userId);
        }

        async function openChat(contactId) {
            currentContact = contacts.find(c => c.id === contactId);
            if (!currentContact) { const res = await apiRequest(`get-user&id=${contactId}`); if (res.success) currentContact = res.data; else return; }
            document.getElementById('chat-name').textContent = currentContact.username;
            document.getElementById('chat-status').textContent = currentContact.status === 'online' ? 'online' : 'klik untuk info';
            const avatarEl = document.getElementById('chat-avatar');
            if (currentContact.avatar) avatarEl.innerHTML = `<img src="upload/${currentContact.avatar}" class="w-full h-full object-cover">`; else avatarEl.innerHTML = `<span class="font-bold text-wa-light text-lg">${currentContact.username.charAt(0).toUpperCase()}</span>`;
            document.getElementById('empty-chat').classList.add('hidden'); document.getElementById('active-chat').classList.remove('hidden'); document.getElementById('active-chat').classList.add('flex');
            document.getElementById('app-container').classList.add('chat-open');
            renderContacts();
            await loadMessages(contactId);
        }

        function closeChat() { document.getElementById('app-container').classList.remove('chat-open'); currentContact = null; }

        async function loadMessages(contactId, lastId = 0) {
            const res = await apiRequest(`get-messages&contact_id=${contactId}&last_id=${lastId}`);
            if (res.success) {
                const hasNewMessages = res.data.length > 0;
                if (lastId === 0) { messages = res.data; renderMessages(); }
                else if (hasNewMessages) { messages = [...messages, ...res.data]; renderMessages(); }
                 const contactIndex = contacts.findIndex(c => c.id === contactId);
                 if (contactIndex !== -1 && contacts[contactIndex].unread_count > 0) { contacts[contactIndex].unread_count = 0; renderContacts(); updateTabTitle(contacts.reduce((sum, c) => sum + c.unread_count, 0)); }
            }
        }

        function renderMessages() {
            const container = document.getElementById('messages-container');
            const isNearBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 100;
            let html = ''; let lastDate = null;
            messages.forEach(msg => {
                const msgDate = new Date(msg.created_at).toDateString();
                if (lastDate !== msgDate) { html += `<div class="flex justify-center my-3"><div class="date-chip">${formatDate(msg.created_at)}</div></div>`; lastDate = msgDate; }
                const isSent = msg.sender_id === currentUser.id; const time = formatTime(msg.created_at); let content = '';
                switch (msg.message_type) {
                    case 'text': content = `<p class="text-lg leading-relaxed whitespace-pre-wrap">${escapeHtml(msg.content)}</p>`; break;
                    case 'image': content = `<img src="upload/${msg.file_path}" alt="Image" class="max-w-full min-w-[180px] rounded-xl cursor-pointer hover:opacity-90 my-1" onclick="openImageModal(this.src)">`; break;
                    case 'video': content = `<video src="upload/${msg.file_path}" controls class="max-w-full min-w-[200px] rounded-xl my-1"></video>`; break;
                    case 'document': content = `<a href="upload/${msg.file_path}" download="${msg.file_name}" class="flex items-center gap-3 p-3 rounded-xl bg-black/20 hover:bg-black/30 my-1"><svg class="w-7 h-7 text-wa-text_muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><span class="text-base truncate">${escapeHtml(msg.file_name)}</span></a>`; break;
                    case 'voice': content = `<div class="flex items-center gap-3"><button onclick="playVoice('${msg.file_path}', this)" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-colors"><svg class="w-5 h-5 play-icon" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></button><div class="flex-1"><div class="h-1 bg-white/20 rounded-full overflow-hidden"><div class="h-full bg-white voice-progress" style="width: 0%"></div></div><p class="text-xs text-white/60 mt-1">${formatDuration(msg.duration || 0)}</p></div></div>`; break;
                }
                const deleteBtn = `<button onclick="event.stopPropagation(); deleteMessage(${msg.id})" class="absolute -right-2 -top-2 bg-red-500 rounded-full p-1.5 opacity-0 group-hover:opacity-100 transition-opacity shadow-lg" title="Hapus"><svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>`;
                html += `<div class="flex ${isSent ? 'justify-end' : 'justify-start'} relative group mb-1">${deleteBtn}<div class="max-w-[88%] ${isSent ? 'bubble-out' : 'bubble-in'} px-4 py-2.5 shadow-sm">${content}<div class="flex items-center justify-end gap-1.5 mt-1.5"><span class="text-xs text-right ${isSent ? 'text-white/60' : 'text-wa-text_muted'}">${time}</span>${isSent ? `<svg class="w-4 h-4 text-white/60" fill="currentColor" viewBox="0 0 24 24"><path d="M18 7l-1.41-1.41-6.34 6.34 1.41 1.41L18 7zm4.24-1.41L11.66 16.17 7.48 12l-1.41 1.41L11.66 19l12-12-1.42-1.41zM.41 13.41L6 19l1.41-1.41L1.83 12 .41 13.41z"/></svg>` : ''}</div></div></div>`;
            });
            container.innerHTML = html;
            if (isNearBottom) container.scrollTop = container.scrollHeight;
        }

        function handleMessageKeydown(e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); } }
        function autoResize(textarea) { textarea.style.height = 'auto'; textarea.style.height = Math.min(textarea.scrollHeight, 100) + 'px'; }
        function attachFile() { document.getElementById('file-input').click(); }
        function handleFileSelect(e) { const file = e.target.files[0]; if (!file) return; selectedFile = file; document.getElementById('file-preview-name').textContent = file.name; document.getElementById('file-preview-container').classList.remove('hidden'); toggleSendButton(); }
        function clearFilePreview() { selectedFile = null; document.getElementById('file-input').value = ''; document.getElementById('file-preview-container').classList.add('hidden'); toggleSendButton(); }
        async function sendMessage() {
            if (!currentContact) return; const input = document.getElementById('message-input'); const content = input.value.trim(); if (!content && !selectedFile) return;
            const formData = new FormData(); formData.append('receiver_id', currentContact.id);
            if (selectedFile) { const type = selectedFile.type.split('/')[0]; const messageType = type === 'image' ? 'image' : type === 'video' ? 'video' : 'document'; formData.append('message_type', messageType); formData.append('file', selectedFile); if (content) formData.append('content', content); } else { formData.append('message_type', 'text'); formData.append('content', content); }
            const res = await apiRequest('send-message', 'POST', formData, true);
            if (res.success) { messages.push(res.data); renderMessages(); input.value = ''; input.style.height = 'auto'; clearFilePreview(); toggleSendButton(); const contactIndex = contacts.findIndex(c => c.id === currentContact.id); if (contactIndex !== -1) { contacts[contactIndex].last_message = content || '[Media]'; contacts[contactIndex].last_message_at = new Date(); contacts.unshift(contacts.splice(contactIndex, 1)[0]); renderContacts(); } }
        }

        function confirmDeleteChat() { if (!currentContact) return; if (confirm(`Hapus chat dengan ${currentContact.username}?`)) { deleteChatHistory(currentContact.id); } }
        async function deleteChatHistory(contactId) { contacts = contacts.filter(c => c.id !== contactId); currentContact = null; closeChat(); document.getElementById('active-chat').classList.add('hidden'); document.getElementById('empty-chat').classList.remove('hidden'); try { await apiRequest('delete-chat', 'POST', { contact_id: contactId }); showToast('Chat dihapus'); } catch (err) { showToast('Gagal menghapus'); } }
        async function deleteMessage(msgId) { if (!confirm('Hapus pesan?')) return; const oldMessages = [...messages]; messages = messages.filter(m => m.id !== msgId); renderMessages(); const contactIndex = contacts.findIndex(c => c.id === currentContact.id); if (contactIndex !== -1) { if (messages.length > 0) { const lastMsg = messages[messages.length - 1]; contacts[contactIndex].last_message = lastMsg.content || '[Media]'; } else { contacts[contactIndex].last_message = ''; } renderContacts(); } try { await apiRequest('delete-message', 'POST', { message_id: msgId }); } catch (err) { messages = oldMessages; renderMessages(); showToast('Error'); } }

        function startPolling() { if (pollTimeout) clearTimeout(pollTimeout); poll(); async function poll() { try { if (currentContact) await loadMessages(currentContact.id, messages.length > 0 ? messages[messages.length - 1].id : 0); await loadContacts(); } catch (error) {} finally { pollTimeout = setTimeout(poll, 3000); } } }

        // ==================== STORY & UTILITIES ====================
        async function loadStories() { const res = await apiRequest('get-stories'); if (res.success) { stories = res.data; renderStories(); } }
        function renderStories() { const container = document.getElementById('stories-container'); container.innerHTML = stories.map((group, index) => { const hasUnviewed = group.stories.some(s => !s.viewed); return `<div class="flex-shrink-0 flex flex-col items-center cursor-pointer" onclick="openStoryViewer(${index})"><div class="w-16 h-16 rounded-full p-0.5 ${hasUnviewed ? 'bg-wa-light' : 'bg-wa-border'}"><div class="w-full h-full rounded-full overflow-hidden bg-wa-bg_input flex items-center justify-center">${group.avatar ? `<img src="upload/${group.avatar}" class="w-full h-full object-cover">` : `<span class="text-wa-text_muted text-sm font-medium">${group.username.charAt(0).toUpperCase()}</span>`}</div></div><span class="text-xs text-wa-text_muted mt-1.5 w-16 text-center truncate">${group.username}</span></div>`; }).join(''); }
        function openStoryViewer(userIndex) { currentStoryUserIndex = userIndex; currentStoryIndex = 0; document.getElementById('story-modal').classList.remove('hidden'); showStory(); }
        function showStory() { const group = stories[currentStoryUserIndex]; const story = group.stories[currentStoryIndex]; if (!story) { closeStoryModal(); return; } document.getElementById('story-username').textContent = group.username; document.getElementById('story-time').textContent = formatTime(story.created_at); const content = document.getElementById('story-content'); if (story.media_type === 'image') content.innerHTML = `<img src="upload/${story.media_path}" class="max-h-full max-w-full object-contain">`; else if (story.media_type === 'video') content.innerHTML = `<video src="upload/${story.media_path}" class="max-h-full max-w-full object-contain" autoplay muted></video>`; else if (story.media_type === 'text') { content.style.backgroundColor = story.background_color; content.innerHTML = `<p class="text-3xl font-bold text-center px-8" style="color: ${story.text_color}">${escapeHtml(story.caption)}</p>`; } const progressContainer = document.getElementById('story-progress'); progressContainer.innerHTML = group.stories.map((s, i) => `<div class="flex-1 h-1 rounded-full overflow-hidden bg-white/30"><div class="h-full bg-white story-progress-bar" style="width: ${i < currentStoryIndex ? '100%' : '0%'}" data-index="${i}"></div></div>`).join(''); apiRequest('view-story', 'POST', { story_id: story.id }); startStoryProgress(); }
        function startStoryProgress() { stopStoryProgress(); const duration = 5000; const startTime = Date.now(); const progressBar = document.querySelector(`.story-progress-bar[data-index="${currentStoryIndex}"]`); storyProgressInterval = setInterval(() => { const elapsed = Date.now() - startTime; const progress = Math.min((elapsed / duration) * 100, 100); if (progressBar) progressBar.style.width = progress + '%'; if (progress >= 100) nextStory(); }, 50); }
        function stopStoryProgress() { if (storyProgressInterval) { clearInterval(storyProgressInterval); storyProgressInterval = null; } }
        function nextStory() { const group = stories[currentStoryUserIndex]; if (currentStoryIndex < group.stories.length - 1) { currentStoryIndex++; showStory(); } else if (currentStoryUserIndex < stories.length - 1) { currentStoryUserIndex++; currentStoryIndex = 0; showStory(); } else closeStoryModal(); }
        function closeStoryModal() { stopStoryProgress(); document.getElementById('story-modal').classList.add('hidden'); document.getElementById('story-content').style.backgroundColor = ''; }
        function openStoryModal() { document.getElementById('create-story-modal').classList.remove('hidden'); }
        function closeCreateStoryModal() { document.getElementById('create-story-modal').classList.add('hidden'); }
        function setStoryType(type) { currentStoryType = type; const imageBtn = document.getElementById('btn-type-image'); const textBtn = document.getElementById('btn-type-text'); const mediaInput = document.getElementById('story-media-area'); const textInput = document.getElementById('story-text-area'); if (type === 'image') { imageBtn.classList.add('bg-wa-light', 'text-wa-dark'); imageBtn.classList.remove('text-wa-text_muted'); textBtn.classList.remove('bg-wa-light', 'text-wa-dark'); textBtn.classList.add('text-wa-text_muted'); mediaInput.classList.remove('hidden'); textInput.classList.add('hidden'); } else { textBtn.classList.add('bg-wa-light', 'text-wa-dark'); textBtn.classList.remove('text-wa-text_muted'); imageBtn.classList.remove('bg-wa-light', 'text-wa-dark'); imageBtn.classList.add('text-wa-text_muted'); mediaInput.classList.add('hidden'); textInput.classList.remove('hidden'); } }
        function handleStoryFile(e) { const file = e.target.files[0]; if (!file) return; selectedStoryFile = file; const container = document.getElementById('story-media-area'); const reader = new FileReader(); reader.onload = (e) => { if (file.type.startsWith('image/')) container.innerHTML = `<img src="${e.target.result}" class="w-full h-28 object-cover rounded-lg">`; else if (file.type.startsWith('video/')) container.innerHTML = `<video src="${e.target.result}" class="w-full h-28 object-cover rounded-lg"></video>`; }; reader.readAsDataURL(file); }
        async function createStory() { const formData = new FormData(); if (currentStoryType === 'text') { const content = document.getElementById('story-text-content').value.trim(); if (!content) { showToast('Tulis cerita'); return; } formData.append('media_type', 'text'); formData.append('caption', content); formData.append('background_color', document.getElementById('story-bg-color').value); formData.append('text_color', document.getElementById('story-text-color').value); } else { if (!selectedStoryFile) { showToast('Pilih file'); return; } formData.append('media_type', selectedStoryFile.type.startsWith('image/') ? 'image' : 'video'); formData.append('media', selectedStoryFile); formData.append('caption', document.getElementById('story-caption-input').value); } const res = await apiRequest('create-story', 'POST', formData, true); if (res.success) { showToast('Story dibuat'); closeCreateStoryModal(); loadStories(); } else showToast(res.message); }
        function openProfileModal() { document.getElementById('profile-modal').classList.remove('hidden'); document.getElementById('profile-username').value = currentUser.username || ''; document.getElementById('profile-bio').value = currentUser.bio || ''; const avatarImg = document.getElementById('profile-avatar-img'); if (currentUser.avatar) avatarImg.src = `upload/${currentUser.avatar}`; else avatarImg.src = `data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%231f2c34' width='100' height='100'/><text x='50' y='55' text-anchor='middle' fill='%238696a0' font-size='40'>${(currentUser.username || '?').charAt(0)}</text></svg>`; }
        function closeProfileModal() { document.getElementById('profile-modal').classList.add('hidden'); }
        async function updateProfile(formData) { const res = await apiRequest('update-profile', 'POST', formData, true); if (res.success) { showToast('Profil update'); currentUser.username = formData.get('username'); closeProfileModal(); } else showToast(res.message); }

        function playVoice(src, btn) { const audio = document.getElementById('voice-player'); const playIcon = btn.querySelector('.play-icon'); if (audio.src && audio.src.includes(src)) { if (audio.paused) { audio.play(); playIcon.innerHTML = '<rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>'; } else { audio.pause(); playIcon.innerHTML = '<path d="M8 5v14l11-7z"/>'; } } else { audio.src = `upload/${src}`; audio.play(); playIcon.innerHTML = '<rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>'; } audio.onended = () => { playIcon.innerHTML = '<path d="M8 5v14l11-7z"/>'; }; }
        function formatTime(dateStr) { if (!dateStr) return ''; return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); }
        function formatDate(dateStr) { if (!dateStr) return ''; const date = new Date(dateStr); const now = new Date(); if (date.toDateString() === now.toDateString()) return 'Hari ini'; if (date.toDateString() === new Date(now.setDate(now.getDate() - 1)).toDateString()) return 'Kemarin'; return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); }
        function formatTimeShort(dateStr) { if (!dateStr) return ''; const date = new Date(dateStr); const now = new Date(); const diff = (now - date) / 1000; if (diff < 86400) return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); return date.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit' }); }
        function formatFileSize(bytes) { if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB'; return (bytes / 1024).toFixed(1) + ' KB'; }
        function formatDuration(seconds) { const mins = Math.floor(seconds / 60); const secs = seconds % 60; return `${mins}:${secs.toString().padStart(2, '0')}`; }
        function escapeHtml(text) { if (!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }
        function openImageModal(src) { const modal = document.createElement('div'); modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black/90'; modal.onclick = () => modal.remove(); modal.innerHTML = `<img src="${src}" class="max-w-full max-h-full object-contain">`; document.body.appendChild(modal); }
        function toggleEmojiPicker() { const input = document.getElementById('message-input'); input.value += '👍'; input.focus(); toggleSendButton(); }
    </script>
</body>
</html>