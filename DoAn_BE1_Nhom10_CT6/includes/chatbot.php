<?php
// includes/chatbot.php - Trợ lý tài chính (Financial Assistant Chatbot Widget v2)
// Tích hợp dạng widget nổi ở góc dưới bên phải màn hình
$is_sub = (isset($is_in_subfolder) && $is_in_subfolder);
$root = $is_sub ? '../' : '';
$current_script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>

<!-- ========================================== -->
<!-- TRỢ LÝ TÀI CHÍNH - FLOATING CHATBOT WIDGET -->
<!-- ========================================== -->

<!-- Nút Chat nổi (Floating Action Button) -->
<div id="pf-chatbot-container">
    <button type="button" 
            id="pf-chatbot-toggle" 
            class="btn shadow-lg" 
            aria-label="Mở Trợ lý tài chính" 
            aria-expanded="false"
            aria-controls="pf-chatbot-window"
            title="Trợ lý tài chính - Hướng dẫn sử dụng hệ thống"
            data-bs-toggle="tooltip" 
            data-bs-placement="left">
        <span class="pf-chatbot-icon-open">
            <i class="bi bi-robot"></i>
        </span>
        <span class="pf-chatbot-icon-close d-none">
            <i class="bi bi-x-lg"></i>
        </span>
        <!-- Chấm xanh báo hiệu trực tuyến -->
        <span class="pf-chatbot-pulse-dot" title="Sẵn sàng hỗ trợ"></span>
        <!-- Nhãn nổi trên desktop -->
        <span class="pf-chatbot-badge-label d-none d-md-inline-block">
            Trợ lý tài chính
        </span>
    </button>

    <!-- Cửa sổ Chat Mini -->
    <div id="pf-chatbot-window" class="shadow-lg d-none" role="dialog" aria-labelledby="pf-chat-title" aria-modal="false">
        <!-- Header -->
        <div class="pf-chat-header d-flex align-items-center justify-content-between px-3 py-2 text-white">
            <div class="d-flex align-items-center gap-2">
                <div class="pf-chat-avatar-header rounded-circle bg-white text-primary d-flex align-items-center justify-content-center shadow-sm">
                    <i class="bi bi-robot fs-5"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold" id="pf-chat-title" style="font-size: 0.95rem;">Trợ lý tài chính</h6>
                    <div class="pf-chat-status d-flex align-items-center gap-1" style="font-size: 0.72rem; opacity: 0.95;">
                        <span class="pf-online-dot"></span> Hiểu tiếng Việt có &amp; không dấu
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" 
                        class="btn btn-sm btn-link text-white text-decoration-none p-1" 
                        id="pf-chat-reset-btn" 
                        title="Xóa hội thoại & bắt đầu lại" 
                        aria-label="Bắt đầu lại cuộc trò chuyện">
                    <i class="bi bi-arrow-clockwise fs-6"></i>
                </button>
                <button type="button" 
                        class="btn btn-sm btn-link text-white text-decoration-none p-1" 
                        id="pf-chat-close-btn" 
                        title="Thu nhỏ cửa sổ (Esc)" 
                        aria-label="Thu nhỏ cửa sổ chat">
                    <i class="bi bi-dash-lg fs-5"></i>
                </button>
            </div>
        </div>

        <!-- Banner thông tin giới hạn (Tuân thủ yêu cầu đề bài) -->
        <div class="pf-chat-disclaimer px-3 py-1 bg-light border-bottom text-muted d-flex align-items-center justify-content-between" style="font-size: 0.72rem;">
            <span><i class="bi bi-shield-check text-primary me-1"></i>Trợ lý hướng dẫn chức năng (Không kết nối AI ngoài)</span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.65rem;">Smart FAQ v2</span>
        </div>

        <!-- Vùng nội dung tin nhắn -->
        <div id="pf-chat-messages" class="pf-chat-body px-3 py-3" tabindex="0" aria-live="polite">
            <!-- Tin nhắn sẽ được tự động kết xuất qua JavaScript -->
        </div>

        <!-- Gợi ý câu hỏi nhanh (Quick Suggestion Chips) -->
        <div class="pf-chat-suggestions px-3 py-2 bg-white border-top">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-muted" style="font-size: 0.74rem;">
                    <i class="bi bi-lightbulb text-warning me-1"></i>Câu hỏi gợi ý:
                </span>
                <span class="text-muted" style="font-size: 0.68rem;">Esc để đóng</span>
            </div>
            <div class="pf-suggestion-chips d-flex flex-wrap gap-1" id="pf-suggestion-container">
                <button type="button" class="btn btn-sm pf-chip" data-question="Làm thế nào để thêm giao dịch?">
                    Thêm giao dịch?
                </button>
                <button type="button" class="btn btn-sm pf-chip" data-question="Cách tạo ngân sách tháng?">
                    Tạo ngân sách tháng?
                </button>
                <button type="button" class="btn btn-sm pf-chip" data-question="Làm sao chuyển tiền giữa các ví?">
                    Chuyển tiền liên ví?
                </button>
                <button type="button" class="btn btn-sm pf-chip" data-question="Cách chia chi phí trong nhóm?">
                    Chia tiền nhóm &amp; QR?
                </button>
                <button type="button" class="btn btn-sm pf-chip" data-question="Tôi xem báo cáo thu chi ở đâu?">
                    Xem báo cáo thu chi?
                </button>
                <button type="button" class="btn btn-sm pf-chip pf-chip-accent" data-question="Cách thêm Mã QR mới cho người mới?">
                    <i class="bi bi-qr-code me-1"></i>Thêm Mã QR mới?
                </button>
            </div>
        </div>

        <!-- Vùng nhập câu hỏi -->
        <div class="pf-chat-footer p-2 bg-light border-top">
            <form id="pf-chat-form" class="d-flex align-items-end gap-2" onsubmit="return false;">
                <div class="flex-grow-1 position-relative">
                    <textarea id="pf-chat-input" 
                              class="form-control" 
                              rows="1" 
                              placeholder="Nhập câu hỏi... (Enter: gửi, Shift+Enter: xuống dòng)" 
                              aria-label="Nhập câu hỏi cho trợ lý tài chính"
                              maxlength="500"></textarea>
                </div>
                <button type="submit" 
                        id="pf-chat-send-btn" 
                        class="btn btn-primary d-flex align-items-center justify-content-center shadow-sm" 
                        aria-label="Gửi tin nhắn"
                        title="Gửi câu hỏi">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- STYLESHEET CHO TRỢ LÝ TÀI CHÍNH WIDGET    -->
<!-- ========================================== -->
<style>
/* Container góc dưới bên phải */
#pf-chatbot-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 1045;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

/* Nút kích hoạt nổi (FAB) */
#pf-chatbot-toggle {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
    color: #ffffff;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-radius: 50px;
    padding: 10px 18px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    font-size: 0.92rem;
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.35);
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    cursor: pointer;
}

#pf-chatbot-toggle:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 12px 28px rgba(37, 99, 235, 0.45);
    background: linear-gradient(135deg, #172554 0%, #1d4ed8 100%);
}

#pf-chatbot-toggle:focus-visible {
    outline: 3px solid #60a5fa;
    outline-offset: 2px;
}

/* Chấm xanh nhấp nháy báo online */
.pf-chatbot-pulse-dot {
    position: absolute;
    top: 6px;
    left: 8px;
    width: 10px;
    height: 10px;
    background-color: #10b981;
    border: 2px solid #ffffff;
    border-radius: 50%;
    animation: pf-pulse 2s infinite;
}

@keyframes pf-pulse {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

/* Khung cửa sổ Chat */
#pf-chatbot-window {
    position: fixed;
    bottom: 88px;
    right: 24px;
    width: 380px;
    max-width: calc(100vw - 32px);
    height: 540px;
    max-height: calc(100vh - 120px);
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid rgba(226, 232, 240, 0.9);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    z-index: 1046;
    animation: pf-slide-up 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes pf-slide-up {
    from {
        opacity: 0;
        transform: translateY(20px) scale(0.96);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Header */
.pf-chat-header {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
    user-select: none;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.pf-chat-avatar-header {
    width: 34px;
    height: 34px;
}

.pf-online-dot {
    display: inline-block;
    width: 7px;
    height: 7px;
    background-color: #34d399;
    border-radius: 50%;
}

/* Thân chat */
.pf-chat-body {
    flex: 1;
    overflow-y: auto;
    background-color: #f8fafc;
    scroll-behavior: smooth;
}

.pf-chat-body:focus-visible {
    outline: none;
}

/* Message rows */
.pf-msg-row {
    display: flex;
    margin-bottom: 14px;
    gap: 8px;
    animation: pf-fade-in 0.2s ease;
}

@keyframes pf-fade-in {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}

.pf-msg-row.pf-msg-bot {
    align-items: flex-start;
}

.pf-msg-row.pf-msg-user {
    justify-content: flex-end;
}

/* Bot avatar */
.pf-msg-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background-color: #2563eb;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    flex-shrink: 0;
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);
}

/* Bubbles */
.pf-bubble {
    max-width: 82%;
    padding: 10px 14px;
    font-size: 0.85rem;
    line-height: 1.45;
    word-break: break-word;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.pf-msg-bot .pf-bubble {
    background-color: #ffffff;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    border-radius: 4px 16px 16px 16px;
}

.pf-msg-user .pf-bubble {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    border-radius: 16px 4px 16px 16px;
}

.pf-bubble-time {
    font-size: 0.65rem;
    margin-top: 4px;
    opacity: 0.75;
}

.pf-msg-user .pf-bubble-time {
    text-align: right;
    color: rgba(255, 255, 255, 0.8);
}

.pf-msg-bot .pf-bubble-time {
    color: #64748b;
}

/* Suggestion Chips */
.pf-chip {
    background-color: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    border-radius: 50px;
    font-size: 0.72rem;
    font-weight: 500;
    padding: 3px 10px;
    transition: all 0.15s ease;
}

.pf-chip:hover, .pf-chip:focus {
    background-color: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
}

.pf-chip-accent {
    background-color: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
}

.pf-chip-accent:hover, .pf-chip-accent:focus {
    background-color: #059669;
    color: #ffffff;
    border-color: #059669;
}

/* Follow-up chips bên dưới câu trả lời Bot */
.pf-followup-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 8px;
    padding-top: 7px;
    border-top: 1px dashed #e2e8f0;
}

.pf-followup-btn {
    background-color: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    font-size: 0.7rem;
    padding: 2px 9px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.pf-followup-btn:hover, .pf-followup-btn:focus-visible {
    background-color: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
    outline: none;
}

/* Input area */
.pf-chat-footer textarea {
    resize: none;
    font-size: 0.84rem;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    max-height: 80px;
    padding: 8px 12px;
}

.pf-chat-footer textarea:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
}

#pf-chat-send-btn {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    flex-shrink: 0;
    background-color: #2563eb;
    border: none;
    transition: all 0.2s;
}

#pf-chat-send-btn:hover {
    background-color: #1d4ed8;
    transform: scale(1.05);
}

/* Typing indicator (3 dots) */
.pf-typing {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 6px;
}

.pf-typing span {
    width: 6px;
    height: 6px;
    background-color: #94a3b8;
    border-radius: 50%;
    animation: pf-bounce 1.4s infinite ease-in-out both;
}

.pf-typing span:nth-child(1) { animation-delay: -0.32s; }
.pf-typing span:nth-child(2) { animation-delay: -0.16s; }
.pf-typing span:nth-child(3) { animation-delay: 0s; }

@keyframes pf-bounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}

/* Responsive cho màn hình điện thoại (< 576px) */
@media (max-width: 576px) {
    #pf-chatbot-container {
        bottom: 16px;
        right: 16px;
    }
    
    #pf-chatbot-toggle {
        padding: 10px;
        border-radius: 50%;
        width: 48px;
        height: 48px;
        justify-content: center;
    }

    #pf-chatbot-window {
        bottom: 74px;
        right: 12px;
        left: 12px;
        width: auto;
        max-width: calc(100vw - 24px);
        height: 480px;
        max-height: calc(100vh - 90px);
    }
}
</style>

<!-- ========================================== -->
<!-- JAVASCRIPT ĐIỀU KHIỂN TRỢ LÝ TÀI CHÍNH      -->
<!-- ========================================== -->
<script>
(function() {
    // Biến ngữ cảnh đường dẫn & trang hiện tại
    const rootPath = "<?= $root ?>";
    const currentPage = "<?= htmlspecialchars($current_script, ENT_QUOTES, 'UTF-8') ?>";
    const HISTORY_KEY = "pf_chatbot_history_v2";
    const OPEN_STATE_KEY = "pf_chatbot_open_v2";

    // Khởi tạo các phần tử DOM
    const toggleBtn = document.getElementById('pf-chatbot-toggle');
    const chatWindow = document.getElementById('pf-chatbot-window');
    const closeBtn = document.getElementById('pf-chat-close-btn');
    const resetBtn = document.getElementById('pf-chat-reset-btn');
    const chatInput = document.getElementById('pf-chat-input');
    const chatForm = document.getElementById('pf-chat-form');
    const messagesContainer = document.getElementById('pf-chat-messages');
    const iconOpen = toggleBtn.querySelector('.pf-chatbot-icon-open');
    const iconClose = toggleBtn.querySelector('.pf-chatbot-icon-close');
    const suggestionContainer = document.getElementById('pf-suggestion-container');

    let chatHistory = [];

    // Hàm mã hóa an toàn chống tấn công XSS
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Chuẩn hóa tiếng Việt không dấu để hiểu cả câu hỏi có dấu & không dấu
    function normalizeText(str) {
        if (!str) return '';
        return String(str)
            .toLowerCase()
            .replace(/đ/g, 'd')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s/]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    // Định dạng giờ hiện tại
    function getCurrentTime() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        return h + ':' + m;
    }

    function saveHistory() {
        try {
            const trimmed = chatHistory.slice(-30);
            sessionStorage.setItem(HISTORY_KEY, JSON.stringify(trimmed));
        } catch (e) {}
    }

    function loadHistory() {
        try {
            const raw = sessionStorage.getItem(HISTORY_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) && parsed.length > 0 ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    // Bật/Tắt cửa sổ Chat
    function toggleChat(forceOpen = null) {
        const isHidden = chatWindow.classList.contains('d-none');
        const shouldOpen = forceOpen !== null ? forceOpen : isHidden;

        if (shouldOpen) {
            chatWindow.classList.remove('d-none');
            iconOpen.classList.add('d-none');
            iconClose.classList.remove('d-none');
            toggleBtn.setAttribute('aria-expanded', 'true');
            try { sessionStorage.setItem(OPEN_STATE_KEY, '1'); } catch (e) {}
            setTimeout(() => { chatInput.focus(); }, 150);
            scrollToBottom();
        } else {
            chatWindow.classList.add('d-none');
            iconOpen.classList.remove('d-none');
            iconClose.classList.add('d-none');
            toggleBtn.setAttribute('aria-expanded', 'false');
            try { sessionStorage.setItem(OPEN_STATE_KEY, '0'); } catch (e) {}
        }
    }

    // Cuộn xuống tin nhắn mới nhất
    function scrollToBottom() {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Render tin nhắn User lên DOM
    function renderUserBubble(text, time) {
        const safeText = escapeHtml(text).replace(/\n/g, '<br>');
        const row = document.createElement('div');
        row.className = 'pf-msg-row pf-msg-user';
        row.innerHTML = `
            <div class="pf-bubble">
                <div class="pf-bubble-content">${safeText}</div>
                <div class="pf-bubble-time">${escapeHtml(time)}</div>
            </div>
        `;
        messagesContainer.appendChild(row);
    }

    // Render tin nhắn Bot lên DOM (kèm follow-up chips nếu có)
    function renderBotBubble(htmlContent, time, followUps = []) {
        const row = document.createElement('div');
        row.className = 'pf-msg-row pf-msg-bot';
        row.innerHTML = `
            <div class="pf-msg-avatar"><i class="bi bi-robot"></i></div>
            <div class="pf-bubble">
                <div class="pf-bubble-content">${htmlContent}</div>
                <div class="pf-followup-slot"></div>
                <div class="pf-bubble-time">${escapeHtml(time)} &bull; Trợ lý tài chính</div>
            </div>
        `;
        if (Array.isArray(followUps) && followUps.length > 0) {
            const slot = row.querySelector('.pf-followup-slot');
            const wrap = document.createElement('div');
            wrap.className = 'pf-followup-wrap';
            followUps.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pf-followup-btn';
                btn.setAttribute('data-question', item);
                btn.textContent = item;
                wrap.appendChild(btn);
            });
            slot.appendChild(wrap);
        }
        messagesContainer.appendChild(row);
    }

    // Thêm tin nhắn của User
    function appendUserMessage(text) {
        const time = getCurrentTime();
        renderUserBubble(text, time);
        chatHistory.push({ role: 'user', text: text, time: time });
        saveHistory();
        scrollToBottom();
    }

    // Hiển thị trạng thái đang trả lời (Typing indicator)
    function showTypingIndicator() {
        const row = document.createElement('div');
        row.className = 'pf-msg-row pf-msg-bot pf-typing-row';
        row.innerHTML = `
            <div class="pf-msg-avatar"><i class="bi bi-robot"></i></div>
            <div class="pf-bubble">
                <div class="pf-typing">
                    <span></span><span></span><span></span>
                </div>
            </div>
        `;
        messagesContainer.appendChild(row);
        scrollToBottom();
        return row;
    }

    // Thêm tin nhắn của Bot
    function appendBotMessage(htmlContent, followUps = []) {
        const time = getCurrentTime();
        renderBotBubble(htmlContent, time, followUps);
        chatHistory.push({ role: 'bot', html: htmlContent, followUps: followUps, time: time });
        saveHistory();
        scrollToBottom();
    }

    // Gợi ý ngữ cảnh theo trang hiện tại
    function getContextHint() {
        const map = {
            'index.php': 'Bạn đang ở trang <strong>Tổng quan</strong> — có thể hỏi tôi cách xem biểu đồ dòng tiền hoặc thêm giao dịch nhanh.',
            'wallets.php': 'Bạn đang ở trang <strong>Ví tiền</strong> — hãy hỏi tôi về cách chuyển tiền liên ví hoặc dùng QR nạp ví.',
            'transactions.php': 'Bạn đang ở trang <strong>Giao dịch</strong> — hãy hỏi tôi về cách thêm thu/chi hoặc dùng bộ lọc nhiều tiêu chí.',
            'budgets.php': 'Bạn đang ở trang <strong>Ngân sách</strong> — tôi có thể giải thích về hạn mức và cảnh báo Vàng/Đỏ.',
            'groups.php': 'Bạn đang ở trang <strong>Nhóm chi tiêu</strong> — hãy hỏi cách tạo nhóm hoặc nhập mã mời.',
            'group_details.php': 'Bạn đang xem <strong>Chi tiết nhóm</strong> — hãy hỏi về cách chia tiền, thuật toán Greedy hoặc quét mã VietQR trả nợ.',
            'reports.php': 'Bạn đang ở trang <strong>Báo cáo</strong> — tôi có thể hướng dẫn quy tắc 50/30/20 hoặc cách xuất Excel/PDF.',
            'qr_codes.php': 'Bạn đang ở trang <strong>Quản lý Mã QR</strong> — tôi có thể hướng dẫn thêm VietQR ngân hàng, tải ảnh QR MoMo/ZaloPay hoặc tạo QR cho người mới.',
            'profile.php': 'Bạn đang ở <strong>Hồ sơ cá nhân</strong> — bạn có thể hỏi về đổi ảnh đại diện, đổi mật khẩu hoặc cài ngân hàng mặc định.'
        };
        return map[currentPage] || 'Tôi có thể hướng dẫn bạn cách quản lý ví, thêm giao dịch, lập ngân sách, chia tiền nhóm, cài đặt Mã QR và xem báo cáo.';
    }

    // Lời chào mở đầu
    function sendWelcomeMessage() {
        messagesContainer.innerHTML = '';
        chatHistory = [];
        try { sessionStorage.removeItem(HISTORY_KEY); } catch (e) {}
        const welcomeHtml = `
            <p class="mb-2 fw-semibold">👋 <strong>Xin chào!</strong> Tôi là <em>Trợ lý tài chính</em> của hệ thống.</p>
            <p class="mb-2 text-secondary" style="font-size: 0.82rem;">${getContextHint()}</p>
            <p class="mb-0 text-muted" style="font-size: 0.78rem;"><em>💡 Tôi hiểu được cả tiếng Việt có dấu và không dấu. Bạn hãy gõ câu hỏi hoặc bấm vào gợi ý bên dưới nhé!</em></p>
        `;
        appendBotMessage(welcomeHtml, ['Cách thêm Mã QR mới cho người mới?', 'Làm sao lọc giao dịch?']);
    }

    // ========================================================
    // BỘ TRI THỨC SMART FAQ v2 (CHẤM ĐIỂM Ý ĐỊNH + KHÔNG DẤU)
    // ========================================================
    const KNOWLEDGE_BASE = [
        {
            id: 'qr_management',
            keywords: [
                { p: 'them ma qr', w: 5 }, { p: 'ma qr moi', w: 5 }, { p: 'nguoi moi', w: 3 },
                { p: 'quan ly ma qr', w: 5 }, { p: 'tai anh qr', w: 4 }, { p: 'upload qr', w: 4 },
                { p: 'qr momo', w: 4 }, { p: 'qr zalopay', w: 4 }, { p: 'qr nhanh', w: 4 },
                { p: 'napas', w: 3 }, { p: 'ma ngan hang', w: 3 }, { p: 'so tai khoan', w: 2 },
                { p: 'qr mac dinh', w: 4 }, { p: 'qr', w: 2 }
            ],
            followUps: ['Cách chia chi phí trong nhóm?', 'Làm sao chuyển tiền giữa các ví?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-qr-code-scan me-1"></i> Quản lý Mã QR &amp; Hỗ trợ Người Mới:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Mở trang <a href="${rootPath}qr_codes.php" class="fw-semibold text-decoration-none">Mã QR</a> trên thanh điều hướng.</li>
                    <li>Bấm <strong>"+ Thêm Mã QR Mới"</strong> và chọn 1 trong 2 cách:
                        <ul>
                            <li><strong>Tạo VietQR Ngân Hàng:</strong> Chọn ngân hàng (19+ ngân hàng VN), nhập Số tài khoản &amp; Tên chủ tài khoản.</li>
                            <li><strong>Tải Ảnh QR Có Sẵn:</strong> Tải ảnh QR MoMo, ZaloPay hoặc ảnh chụp ngân hàng (JPG/PNG/WEBP &le; 5MB).</li>
                        </ul>
                    </li>
                    <li>Tích <em>"Đặt làm Mã QR mặc định"</em> để hệ thống tự gắn QR của bạn khi nhận tiền nợ nhóm.</li>
                    <li><strong>Với người mới chưa có QR:</strong> Dùng nút <strong>"Tạo QR Nhanh"</strong> ở trang Mã QR hoặc ngay trong chi tiết nhóm để tạo mã chuyển khoản tức thì!</li>
                </ol>
            `
        },
        {
            id: 'filter_transactions',
            keywords: [
                { p: 'bo loc', w: 5 }, { p: 'loc giao dich', w: 6 }, { p: 'tim kiem giao dich', w: 5 },
                { p: 'loc theo ngay', w: 5 }, { p: 'loc theo vi', w: 4 }, { p: 'tim giao dich', w: 4 },
                { p: 'tu khoa', w: 3 }, { p: 'loc chi tieu', w: 4 }
            ],
            followUps: ['Làm thế nào để thêm giao dịch?', 'Tôi xem báo cáo thu chi ở đâu?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-funnel me-1"></i> Cách dùng Bộ lọc Giao dịch đa tiêu chí:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Vào trang <a href="${rootPath}transactions.php" class="fw-semibold text-decoration-none">Giao dịch</a>.</li>
                    <li>Tại khung <strong>"Bộ Lọc Tìm Kiếm Giao Dịch"</strong>, bạn có thể lọc theo:
                        <ul>
                            <li><strong>Từ ngày &ndash; Đến ngày</strong> (mặc định đầu tháng đến cuối tháng).</li>
                            <li><strong>Loại:</strong> Tất cả / Khoản Thu (+) / Khoản Chi (-).</li>
                            <li><strong>Ví tiền</strong> &amp; <strong>Danh mục</strong> cụ thể.</li>
                            <li><strong>Từ khóa:</strong> Tìm nhanh theo ghi chú giao dịch.</li>
                        </ul>
                    </li>
                    <li>Bấm <strong>"Áp Dụng Lọc"</strong> hoặc bấm <strong>"Đặt lại"</strong> để về mặc định.</li>
                </ol>
            `
        },
        {
            id: 'add_transaction',
            keywords: [
                { p: 'them giao dich', w: 6 }, { p: 'tao giao dich', w: 5 }, { p: 'ghi giao dich', w: 5 },
                { p: 'khoan chi', w: 3 }, { p: 'khoan thu', w: 3 }, { p: 'nhap chi tieu', w: 4 },
                { p: 'them thu chi', w: 5 }, { p: 'giao dich', w: 2 }
            ],
            followUps: ['Làm sao lọc giao dịch?', 'Cách tạo ngân sách tháng?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-arrow-left-right me-1"></i> Cách thêm giao dịch thu / chi:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Truy cập trang <a href="${rootPath}transactions.php" class="fw-semibold text-decoration-none">Giao dịch</a>.</li>
                    <li>Bấm nút <strong>"+ Ghi Giao Dịch Mới"</strong>.</li>
                    <li>Chọn loại: <strong>Khoản Chi (-)</strong> hoặc <strong>Khoản Thu (+)</strong>.</li>
                    <li>Nhập số tiền, chọn <em>Danh mục</em> (Ăn uống, Giải trí, Lương...) và <em>Ví nguồn</em>.</li>
                    <li>Nhập ghi chú (nếu có) và bấm <strong>"Lưu Giao Dịch"</strong>.</li>
                </ol>
                <div class="alert alert-info py-1 px-2 mb-0 small" style="font-size: 0.75rem;">
                    <i class="bi bi-info-circle me-1"></i> Số dư ví sẽ được cập nhật ngay lập tức sau khi lưu.
                </div>
            `
        },
        {
            id: 'budget_alert',
            keywords: [
                { p: 'ngan sach', w: 5 }, { p: 'han muc', w: 5 }, { p: 'budget', w: 5 },
                { p: 'canh bao do', w: 4 }, { p: 'canh bao vang', w: 4 }, { p: 'vuot dinh muc', w: 4 },
                { p: 'ke hoach chi tieu', w: 4 }
            ],
            followUps: ['Làm thế nào để thêm giao dịch?', 'Thông báo hoạt động thế nào?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-pie-chart me-1"></i> Cách thiết lập hạn mức Ngân sách:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Vào mục <a href="${rootPath}budgets.php" class="fw-semibold text-decoration-none">Ngân sách</a> trên thanh điều hướng.</li>
                    <li>Chọn <strong>Tháng/Năm</strong> bạn muốn lập kế hoạch chi tiêu.</li>
                    <li>Bấm <strong>"+ Thiết Lập Ngân Sách Mới"</strong>, chọn Danh mục và nhập số tiền hạn mức tối đa.</li>
                    <li>Bấm <strong>"Lưu Ngân Sách"</strong>.</li>
                </ol>
                <div class="small text-secondary mb-1"><strong>Hệ thống cảnh báo 2 cấp độ:</strong></div>
                <ul class="ps-3 mb-0 small">
                    <li><span class="badge bg-warning text-dark">VÀNG</span>: Khi chi tiêu đạt từ <strong>80% &ndash; 99%</strong>.</li>
                    <li><span class="badge bg-danger">ĐỎ</span>: Khi chi tiêu vượt <strong>100%</strong> hạn mức (tự tạo thông báo đỏ).</li>
                </ul>
            `
        },
        {
            id: 'wallets_transfer',
            keywords: [
                { p: 'chuyen tien', w: 5 }, { p: 'lien vi', w: 5 }, { p: 'cac vi', w: 4 },
                { p: 'vi tien', w: 4 }, { p: 'tao vi', w: 5 }, { p: 'them vi', w: 5 },
                { p: 'nap vi', w: 4 }, { p: 'qr vi', w: 4 }
            ],
            followUps: ['Cách thêm Mã QR mới cho người mới?', 'Làm thế nào để thêm giao dịch?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-wallet2 me-1"></i> Quản lý &amp; Chuyển tiền liên ví:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Mở trang <a href="${rootPath}wallets.php" class="fw-semibold text-decoration-none">Ví tiền</a>.</li>
                    <li>Để thêm ví mới (Tiền mặt, Ngân hàng, Ví điện tử): bấm <strong>"+ Thêm Ví Mới"</strong>.</li>
                    <li>Để chuyển tiền: bấm nút <strong>"Chuyển Tiền Liên Ví"</strong>, chọn <em>Ví chuyển</em>, <em>Ví nhận</em>, nhập <em>Số tiền</em> và xác nhận.</li>
                    <li>Với ví loại <strong>Ngân hàng (BANK)</strong>, bấm nút <strong>"QR Ví"</strong> để hiện mã VietQR nạp tiền nhanh.</li>
                </ol>
                <div class="alert alert-success py-1 px-2 mb-0 small" style="font-size: 0.75rem;">
                    <i class="bi bi-check-circle me-1"></i> Giao dịch là nguyên tử (Atomic): ví gửi giảm và ví nhận tăng đồng thời!
                </div>
            `
        },
        {
            id: 'greedy_algorithm',
            keywords: [
                { p: 'greedy', w: 6 }, { p: 'thuat toan', w: 5 }, { p: 'tham lam', w: 6 },
                { p: 'toi uu no', w: 5 }, { p: 'n - 1', w: 5 }, { p: 'triet tieu cong no', w: 5 }
            ],
            followUps: ['Cách chia chi phí trong nhóm?', 'Cách thêm Mã QR mới cho người mới?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-cpu me-1"></i> Thuật toán Greedy Debt Simplification:</div>
                <p class="small mb-2">Thay vì các thành viên phải chuyển tiền qua lại chéo nhau tối đa <strong>N(N-1)/2</strong> lần, hệ thống dùng thuật toán Tham lam:</p>
                <ol class="ps-3 mb-0 small">
                    <li>Tính <strong>Số dư ròng (Net Balance)</strong> = Tổng đã trả &minus; Tổng phần phải chịu.</li>
                    <li>Chia thành 2 nhóm: <em>Chủ nợ (+)</em> và <em>Con nợ (-)</em>.</li>
                    <li>Ghép đôi người nợ nhiều nhất trả cho người cần thu nhiều nhất cho đến khi cân bằng.</li>
                    <li>Đảm bảo số lần chuyển tiền thực tế <strong>tối đa N &minus; 1 giao dịch</strong> và bảo toàn tổng tiền bằng 0!</li>
                </ol>
            `
        },
        {
            id: 'group_split',
            keywords: [
                { p: 'chia chi phi', w: 6 }, { p: 'chi tieu nhom', w: 5 }, { p: 'chia tien', w: 5 },
                { p: 'nhom', w: 3 }, { p: 'ma moi', w: 4 }, { p: 'cong no', w: 4 },
                { p: 'tra no', w: 4 }, { p: 'split', w: 4 }
            ],
            followUps: ['Thuật toán Greedy hoạt động thế nào?', 'Cách thêm Mã QR mới cho người mới?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-people me-1"></i> Chi tiêu nhóm &amp; Quyết toán VietQR:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Vào mục <a href="${rootPath}groups.php" class="fw-semibold text-decoration-none">Nhóm chi tiêu</a>.</li>
                    <li>Tạo nhóm mới (chia sẻ mã <code>GRP-XXXXXX</code> cho bạn bè) hoặc nhập mã mời để tham gia.</li>
                    <li>Bấm <strong>"+ Thêm Khoản Chi Chung"</strong>: Hỗ trợ 3 kiểu chia: <em>Chia đều (Equal)</em>, <em>Theo % (Percentage)</em>, hoặc <em>Số tiền chỉ định (Exact)</em>.</li>
                    <li>Ở mục <strong>"Lệnh Thanh Toán Đề Xuất"</strong>, bấm <strong>"Mã VietQR"</strong>: QR tự động lấy đúng tài khoản ngân hàng của người nhận!</li>
                </ol>
            `
        },
        {
            id: 'reports_export',
            keywords: [
                { p: 'bao cao', w: 5 }, { p: 'thong ke', w: 5 }, { p: 'bieu do', w: 5 },
                { p: 'excel', w: 5 }, { p: 'pdf', w: 5 }, { p: '50/30/20', w: 6 },
                { p: '50 30 20', w: 6 }, { p: 'xuat file', w: 5 }, { p: 'sao ke', w: 4 }
            ],
            followUps: ['Làm sao lọc giao dịch?', 'Cách tạo ngân sách tháng?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-bar-chart-line me-1"></i> Báo cáo, Biểu đồ &amp; Xuất dữ liệu:</div>
                <ol class="ps-3 mb-2 small">
                    <li>Truy cập trang <a href="${rootPath}reports.php" class="fw-semibold text-decoration-none">Báo cáo</a>.</li>
                    <li>Xem 3 biểu đồ Chart.js: <strong>Donut</strong> (tỷ trọng danh mục), <strong>Bar kép</strong> (Thu vs Chi 6 tháng) và <strong>Line</strong> (xu hướng 14 ngày).</li>
                    <li>Xem phân tích thói quen theo <strong>Quy tắc 50/30/20</strong> (50% Thiết yếu &bull; 30% Mong muốn &bull; 20% Tiết kiệm).</li>
                    <li>Bấm <strong>"Xuất Excel (.xls)"</strong> hoặc <strong>"In PDF sao kê"</strong> ở góc trên trang để tải sao kê chuẩn tiếng Việt.</li>
                </ol>
            `
        },
        {
            id: 'profile_avatar_bank',
            keywords: [
                { p: 'ho so', w: 5 }, { p: 'avatar', w: 5 }, { p: 'anh dai dien', w: 5 },
                { p: 'doi mat khau', w: 6 }, { p: 'mat khau', w: 4 }, { p: 'the ngan hang', w: 4 },
                { p: 'tai khoan', w: 3 }
            ],
            followUps: ['Cách thêm Mã QR mới cho người mới?', 'Thông báo hoạt động thế nào?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-person-circle me-1"></i> Hồ sơ cá nhân, Avatar &amp; Thẻ ngân hàng:</div>
                <ol class="ps-3 mb-0 small">
                    <li>Nhấp vào tên/avatar của bạn ở góc trên bên phải thanh Navbar &rarr; Chọn <a href="${rootPath}users/profile.php" class="fw-semibold text-decoration-none">Hồ sơ cá nhân</a>.</li>
                    <li><strong>Đổi Avatar:</strong> Bấm <em>"Chọn ảnh tùy thích..."</em> &rarr; Xem trước &rarr; Bấm <em>"Lưu ảnh mới"</em> (JPG, PNG, WEBP, GIF &le; 5MB).</li>
                    <li><strong>Cấu hình Ngân hàng mặc định:</strong> Chọn Ngân hàng + STK + Tên chủ tài khoản để hiển thị Thẻ ATM số và sinh mã VietQR mặc định.</li>
                    <li>Tại đây cũng có form cập nhật SĐT và đổi mật khẩu (mã hóa Bcrypt).</li>
                </ol>
            `
        },
        {
            id: 'notifications',
            keywords: [
                { p: 'thong bao', w: 6 }, { p: 'chuong', w: 4 }, { p: 'chua doc', w: 4 },
                { p: 'xoa thong bao', w: 5 }
            ],
            followUps: ['Cách tạo ngân sách tháng?', 'Hồ sơ cá nhân có gì?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-bell me-1"></i> Trung tâm thông báo:</div>
                <p class="small mb-2">Nhấp vào biểu tượng <strong>Chuông thông báo</strong> trên thanh Navbar:</p>
                <ul class="ps-3 mb-0 small">
                    <li>Thông báo chưa đọc có <strong>chấm xanh</strong> và chữ in đậm; sau khi nhấp đọc sẽ mất dấu chưa đọc.</li>
                    <li><strong>Nhấp vào nội dung thông báo:</strong> Tự động đánh dấu đã đọc và chuyển sang trang liên quan (Ngân sách hoặc Nhóm).</li>
                    <li>Có nút xóa từng thông báo, đánh dấu tất cả đã đọc hoặc <em>"Xóa hết"</em>.</li>
                </ul>
            `
        },
        {
            id: 'security_privacy',
            keywords: [
                { p: 'bao mat', w: 5 }, { p: 'an toan', w: 4 }, { p: 'admin', w: 4 },
                { p: 'du lieu', w: 3 }, { p: 'ai ngoai', w: 5 }
            ],
            followUps: ['Cách thêm Mã QR mới cho người mới?', 'Hồ sơ cá nhân có gì?'],
            reply: () => `
                <div class="fw-bold mb-1 text-primary"><i class="bi bi-shield-lock me-1"></i> An toàn &amp; Bảo mật dữ liệu:</div>
                <ul class="ps-3 mb-0 small">
                    <li>Mật khẩu được băm an toàn bằng <strong>Bcrypt</strong>; truy vấn CSDL dùng <strong>Prepared Statements</strong> chống SQL Injection.</li>
                    <li>Trợ lý này hoạt động <strong>100% cục bộ</strong> trên trình duyệt, <strong>không gửi</strong> dữ liệu tài chính hay mật khẩu ra dịch vụ AI bên ngoài và <strong>không tự ý sửa/xóa</strong> dữ liệu của bạn.</li>
                </ul>
            `
        },
        {
            id: 'greeting',
            keywords: [
                { p: 'xin chao', w: 5 }, { p: 'chao ban', w: 5 }, { p: 'hello', w: 5 },
                { p: 'hi', w: 4 }, { p: 'chao', w: 3 }, { p: 'cam on', w: 5 }, { p: 'thank', w: 5 }
            ],
            followUps: ['Làm thế nào để thêm giao dịch?', 'Cách thêm Mã QR mới cho người mới?'],
            reply: () => `
                <p class="mb-1">Xin chào bạn! 😊 Tôi là <strong>Trợ lý tài chính</strong> của website.</p>
                <p class="mb-0 small text-secondary">Bạn có thể hỏi bất kỳ thao tác nào (gõ có dấu hay không dấu đều được) về: <em>Ví tiền, Giao dịch, Bộ lọc, Ngân sách, Nhóm chi tiêu, Mã QR, Báo cáo 50/30/20</em>!</p>
            `
        }
    ];

    function matchAnswer(question) {
        const norm = normalizeText(question);
        if (!norm) return { html: '', followUps: [] };

        let bestIntent = null;
        let bestScore = 0;

        for (const intent of KNOWLEDGE_BASE) {
            let score = 0;
            for (const kw of intent.keywords) {
                if (kw.p === norm) {
                    score += kw.w * 2;
                } else if (norm.includes(kw.p)) {
                    score += kw.w;
                }
            }
            if (score > bestScore) {
                bestScore = score;
                bestIntent = intent;
            }
        }

        if (bestIntent && bestScore >= 2) {
            return {
                html: bestIntent.reply(),
                followUps: bestIntent.followUps || []
            };
        }

        // Fallback thân thiện khi câu hỏi ngoài phạm vi
        return {
            html: `
                <div class="mb-1 text-dark">
                    Xin lỗi, tôi chưa tìm thấy hướng dẫn phù hợp cho câu hỏi <em>"${escapeHtml(question)}"</em>.
                </div>
                <div class="small text-secondary mb-2">
                    Vì tôi là <strong>Trợ lý hướng dẫn chức năng mẫu</strong> (không kết nối dịch vụ AI ngoài), tôi chỉ giải đáp các thao tác hiện có trên hệ thống:
                </div>
                <ul class="ps-3 mb-2 small text-muted">
                    <li>Thêm giao dịch thu/chi &amp; bộ lọc đa tiêu chí</li>
                    <li>Ngân sách tháng &amp; cảnh báo Vàng/Đỏ</li>
                    <li>Quản lý ví, chuyển tiền liên ví &amp; QR Ví</li>
                    <li>Chi tiêu nhóm, thuật toán Greedy &amp; Quản lý Mã QR riêng</li>
                    <li>Biểu đồ Chart.js, quy tắc 50/30/20 &amp; xuất Excel/PDF</li>
                </ul>
                <div class="small text-primary fw-semibold">
                    👉 Hãy chọn một câu hỏi gợi ý bên dưới để xem hướng dẫn chi tiết!
                </div>
            `,
            followUps: ['Cách thêm Mã QR mới cho người mới?', 'Thuật toán Greedy hoạt động thế nào?']
        };
    }

    // Xử lý gửi tin nhắn
    function handleSendMessage(customText = null) {
        const text = customText !== null ? customText : chatInput.value.trim();
        if (!text) return;

        if (customText === null) {
            chatInput.value = '';
            chatInput.style.height = 'auto';
        }

        appendUserMessage(text);
        const typingElement = showTypingIndicator();

        setTimeout(() => {
            if (typingElement && typingElement.parentNode) {
                typingElement.parentNode.removeChild(typingElement);
            }
            const res = matchAnswer(text);
            appendBotMessage(res.html, res.followUps);
        }, 320);
    }

    // SỰ KIỆN: Bấm nút Toggle Chat
    toggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        toggleChat();
    });

    // SỰ KIỆN: Bấm nút Đóng chat
    closeBtn.addEventListener('click', function(e) {
        e.preventDefault();
        toggleChat(false);
    });

    // SỰ KIỆN: Nhấn Esc để đóng nhanh cửa sổ chat
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !chatWindow.classList.contains('d-none')) {
            toggleChat(false);
            toggleBtn.focus();
        }
    });

    // SỰ KIỆN: Bấm nút Reset cuộc hội thoại
    resetBtn.addEventListener('click', function(e) {
        e.preventDefault();
        sendWelcomeMessage();
        chatInput.focus();
    });

    // SỰ KIỆN: Gửi form
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        handleSendMessage();
    });

    // SỰ KIỆN: Bàn phím trên textarea (Enter gửi, Shift+Enter xuống dòng)
    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            handleSendMessage();
        }
    });

    // Tự động co giãn textarea theo nội dung
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
        this.style.overflowY = (this.scrollHeight > 80) ? 'auto' : 'hidden';
    });

    // SỰ KIỆN: Nhấp vào các gợi ý (Quick Suggestion Chips hoặc Follow-up Chips trong tin nhắn)
    suggestionContainer.addEventListener('click', function(e) {
        const chip = e.target.closest('.pf-chip');
        if (chip) {
            const question = chip.getAttribute('data-question');
            if (question) handleSendMessage(question);
        }
    });

    messagesContainer.addEventListener('click', function(e) {
        const fbtn = e.target.closest('.pf-followup-btn');
        if (fbtn) {
            const question = fbtn.getAttribute('data-question');
            if (question) handleSendMessage(question);
        }
    });

    // Khởi tạo từ lịch sử session hoặc tin nhắn chào
    const savedHistory = loadHistory();
    if (savedHistory) {
        chatHistory = savedHistory;
        messagesContainer.innerHTML = '';
        savedHistory.forEach(msg => {
            if (msg.role === 'user') {
                renderUserBubble(msg.text, msg.time || '');
            } else {
                renderBotBubble(msg.html, msg.time || '', msg.followUps || []);
            }
        });
        scrollToBottom();
    } else {
        sendWelcomeMessage();
    }

    try {
        if (sessionStorage.getItem(OPEN_STATE_KEY) === '1') {
            toggleChat(true);
        }
    } catch (e) {}
})();
</script>
