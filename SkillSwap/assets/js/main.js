/**
 * SkillSwap - Core JavaScript Actions
 * Coordinates: Toast notifications, Dynamic Search, AJAX Chats, Dashboard Charts
 */

document.addEventListener('DOMContentLoaded', function () {
    // --------------------------------------------------
    // 1. Toast Notification Helper
    // --------------------------------------------------
    window.showToast = function (message, type = 'info') {
        const toastEl = document.getElementById('liveToast');
        if (!toastEl) return;
        
        const toastIcon = document.getElementById('toastIcon');
        const toastMsg = document.getElementById('toastMsg');
        
        // Reset classes
        toastEl.className = 'toast align-items-center border-0 shadow';
        toastIcon.className = 'fa-solid';
        
        // Apply type styles
        switch (type) {
            case 'success':
                toastEl.classList.add('bg-success', 'text-white');
                toastIcon.classList.add('fa-circle-check');
                break;
            case 'danger':
                toastEl.classList.add('bg-danger', 'text-white');
                toastIcon.classList.add('fa-circle-exclamation');
                break;
            case 'warning':
                toastEl.classList.add('bg-warning', 'text-dark');
                toastIcon.classList.add('fa-triangle-exclamation');
                break;
            case 'info':
            default:
                toastEl.classList.add('bg-primary', 'text-white');
                toastIcon.classList.add('fa-circle-info');
        }
        
        toastMsg.textContent = message;
        
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
    };

    // --------------------------------------------------
    // 2. Mark All Notifications Read
    // --------------------------------------------------
    const markAllReadBtn = document.getElementById('markAllRead');
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function (e) {
            e.preventDefault();
            fetch('api/manage_request.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_notifications_read'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Notifications marked as read.', 'success');
                    const badges = document.querySelectorAll('.translate-middle');
                    badges.forEach(b => b.remove());
                    const dropdownItems = document.querySelectorAll('.notification-dropdown .bg-light-info');
                    dropdownItems.forEach(item => item.classList.remove('bg-light-info'));
                }
            })
            .catch(err => console.error(err));
        });
    }

    // --------------------------------------------------
    // 3. Dynamic AJAX Search (search.php & index.php)
    // --------------------------------------------------
    const searchForm = document.getElementById('searchForm');
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const levelFilter = document.getElementById('levelFilter');
    const typeFilter = document.getElementById('typeFilter');
    const searchResults = document.getElementById('searchResults');

    if (searchResults && (searchInput || categoryFilter || levelFilter || typeFilter)) {
        const fetchResults = () => {
            const query = searchInput ? searchInput.value : '';
            const category = categoryFilter ? categoryFilter.value : '';
            const level = levelFilter ? levelFilter.value : '';
            const type = typeFilter ? typeFilter.value : '';

            // Loading state
            searchResults.innerHTML = `
                <div class="col-12 text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-muted mt-2">Searching the SkillSwap network...</p>
                </div>
            `;

            const url = `api/search_skills.php?q=${encodeURIComponent(query)}&category=${category}&level=${level}&type=${type}`;
            
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.length === 0) {
                        searchResults.innerHTML = `
                            <div class="col-12 text-center py-5 card-premium p-4">
                                <i class="fa-solid fa-face-sad-tear text-muted fs-1 mb-3"></i>
                                <h5 class="fw-bold">No Match Found</h5>
                                <p class="text-muted text-sm mb-0">Try adjusting your search filters or input query keywords.</p>
                            </div>
                        `;
                        return;
                    }

                    let html = '';
                    data.forEach(item => {
                        const levelClass = item.level === 'Beginner' ? 'badge-beginner' : (item.level === 'Intermediate' ? 'badge-intermediate' : 'badge-expert');
                        const typeClass = item.type === 'offer' ? 'badge-offer' : 'badge-want';
                        const typeLabel = item.type === 'offer' ? 'Teaches' : 'Wants to Learn';
                        
                        html += `
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card card-premium h-100 d-flex flex-column justify-content-between">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="type-badge ${typeClass}">${typeLabel}</span>
                                            <span class="experience-badge ${levelClass}">${item.level}</span>
                                        </div>
                                        <h5 class="card-title fw-bold text-dark mb-1">${escapeHtml(item.title)}</h5>
                                        <p class="text-primary-gradient text-xs fw-semibold mb-3">
                                            <i class="fa-solid fa-tag me-1"></i> ${escapeHtml(item.category_name)}
                                        </p>
                                        <p class="card-text text-muted text-sm line-clamp-3 mb-4">${escapeHtml(item.description || 'No description provided.')}</p>
                                    </div>
                                    <div class="card-footer bg-transparent border-top p-3 d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="uploads/${escapeHtml(item.profile_pic)}" alt="Avatar" class="avatar-sm rounded-circle border">
                                            <div>
                                                <small class="d-block fw-bold text-dark text-xs">${escapeHtml(item.user_name)}</small>
                                                <small class="text-warning text-xxs">
                                                    <i class="fa-solid fa-star"></i> ${parseFloat(item.reputation).toFixed(1)}/5.0
                                                </small>
                                            </div>
                                        </div>
                                        <a href="profile.php?id=${item.user_id}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Connect</a>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    searchResults.innerHTML = html;
                })
                .catch(err => {
                    console.error(err);
                    searchResults.innerHTML = `<div class="col-12 text-center py-5"><p class="text-danger">An error occurred while fetching skills. Please refresh the page.</p></div>`;
                });
        };

        // Trigger searches on events
        if (searchInput) searchInput.addEventListener('input', debounce(fetchResults, 300));
        if (categoryFilter) categoryFilter.addEventListener('change', fetchResults);
        if (levelFilter) levelFilter.addEventListener('change', fetchResults);
        if (typeFilter) typeFilter.addEventListener('change', fetchResults);
    }

    // --------------------------------------------------
    // 4. AJAX Messaging / Real-Time Chat (messages.php)
    // --------------------------------------------------
    const chatMsgForm = document.getElementById('chatMsgForm');
    const chatMsgInput = document.getElementById('chatMsgInput');
    const chatMessagesContainer = document.getElementById('chatMessagesContainer');
    const currentRequestIdInput = document.getElementById('currentRequestId');

    if (chatMessagesContainer && currentRequestIdInput) {
        const requestId = currentRequestIdInput.value;

        // Auto Scroll Chat Window
        const scrollChatToBottom = () => {
            chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
        };

        scrollChatToBottom();

        // Fetch Messages via AJAX Poll
        const fetchNewMessages = () => {
            fetch(`api/chat.php?request_id=${requestId}`)
                .then(res => res.json())
                .then(messages => {
                    // Check if count of items changed (simple rendering refresh)
                    const currentBubbles = chatMessagesContainer.querySelectorAll('.chat-bubble').length;
                    if (messages.length !== currentBubbles) {
                        let html = '';
                        messages.forEach(msg => {
                            const isMe = msg.is_me ? 'sent' : 'received';
                            html += `
                                <div class="chat-bubble ${isMe}">
                                    <span>${escapeHtml(msg.message)}</span>
                                    <span class="chat-time">${msg.time}</span>
                                </div>
                            `;
                        });
                        chatMessagesContainer.innerHTML = html;
                        scrollChatToBottom();
                    }
                })
                .catch(err => console.error(err));
        };

        // Poll chat every 3 seconds
        setInterval(fetchNewMessages, 3000);

        // Submit message via AJAX
        if (chatMsgForm) {
            chatMsgForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const msgText = chatMsgInput.value.trim();
                if (!msgText) return;

                chatMsgInput.value = ''; // Clear input

                fetch('api/chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `request_id=${requestId}&message=${encodeURIComponent(msgText)}`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Immediately append sent message to feel instant
                        const now = new Date();
                        const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                        const bubble = document.createElement('div');
                        bubble.className = 'chat-bubble sent';
                        bubble.innerHTML = `
                            <span>${escapeHtml(msgText)}</span>
                            <span class="chat-time">${timeStr}</span>
                        `;
                        chatMessagesContainer.appendChild(bubble);
                        scrollChatToBottom();
                    } else {
                        showToast(data.message || 'Failed to send message.', 'danger');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast('Network error, message not sent.', 'danger');
                });
            });
        }
    }

    // --------------------------------------------------
    // 5. Dynamic Dashboard Analytics (dashboard.php)
    // --------------------------------------------------
    const chartCtx = document.getElementById('analyticsChart');
    if (chartCtx) {
        // Fetch values from data-attributes
        const labelsData = JSON.parse(chartCtx.getAttribute('data-labels') || '[]');
        const valuesData = JSON.parse(chartCtx.getAttribute('data-values') || '[]');

        new Chart(chartCtx, {
            type: 'doughnut',
            data: {
                labels: labelsData,
                datasets: [{
                    label: 'Listed Skill Categories',
                    data: valuesData,
                    backgroundColor: [
                        '#6366f1', // Indigo
                        '#a855f7', // Purple
                        '#ec4899', // Pink
                        '#10b981', // Emerald
                        '#f59e0b', // Amber
                        '#ef4444', // Red
                        '#3b82f6', // Blue
                        '#64748b'  // Slate
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans',
                                size: 11
                            },
                            color: '#64748b'
                        }
                    }
                },
                cutout: '70%'
            }
        });
    }

    // --------------------------------------------------
    // HELPERS & SECURE PARSERS
    // --------------------------------------------------
    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
});
