@push('scripts')
    @once
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
        <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

        <script>
            window.activeQuillInstances = window.activeQuillInstances || {};

            function initQuillEditors() {
                if (typeof Quill === 'undefined') return;
                document.querySelectorAll('[id^="editor-"]').forEach(function(editorEl) {
                    if (!editorEl.classList.contains('ql-container')) {
                        let q = new Quill('#' + editorEl.id, {
                            theme: 'snow',
                            placeholder: 'Write a comment or clinical note...',
                            modules: { 
                                toolbar: [ 
                                    ['bold', 'italic', 'underline', 'strike'], 
                                    ['link'] 
                                ] 
                            } 
                        });
                        window.activeQuillInstances[editorEl.id] = q;
                    }
                });

                document.querySelectorAll('.chat-history').forEach(function(box) {
                    box.scrollTop = box.scrollHeight;
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener("DOMContentLoaded", initQuillEditors);
            } else {
                initQuillEditors();
            }

            // Ensure dynamic/Alpine modals trigger Quill initialization if opened
            document.addEventListener("click", function(e) {
                if (e.target.closest('[id^="editor-"]') || e.target.closest('button') || e.target.closest('a')) {
                    setTimeout(initQuillEditors, 50);
                    setTimeout(initQuillEditors, 200);
                }
            });

            window.submitCommentAjax = async function(e, itemId) {
                e.preventDefault(); 

                let form = document.getElementById('comment-form-' + itemId);
                if (!form) return;

                let submitBtn = document.getElementById('btn-submit-' + itemId) || form.querySelector('button[type="submit"]');
                let hiddenBody = document.getElementById('hidden-body-' + itemId);
                let editorId = 'editor-' + itemId;
                let quill = window.activeQuillInstances[editorId];

                if (!quill && typeof Quill !== 'undefined') {
                    initQuillEditors();
                    quill = window.activeQuillInstances[editorId];
                }

                let htmlContent = '';
                let textLength = 0;
                if (quill) {
                    htmlContent = quill.root.innerHTML;
                    textLength = quill.getText().trim().length;
                } else {
                    let rawEl = document.querySelector('#' + editorId + ' .ql-editor');
                    if (rawEl) {
                        htmlContent = rawEl.innerHTML;
                        textLength = rawEl.textContent.trim().length;
                    } else if (hiddenBody) {
                        htmlContent = hiddenBody.value;
                        textLength = htmlContent.trim().length;
                    }
                }

                if (textLength === 0 || htmlContent === '<p><br></p>' || htmlContent.trim() === '') {
                    if (window.showToast) {
                        window.showToast('Please type a comment before posting.', 'warning');
                    }
                    return;
                }
                
                if (hiddenBody) {
                    hiddenBody.value = htmlContent;
                }

                let originalBtnHtml = submitBtn ? submitBtn.innerHTML : '<i class="fa-solid fa-paper-plane text-[10px]"></i> <span>Post Comment</span>';
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-[10px]"></i> <span>Posting...</span>';
                    submitBtn.disabled = true;
                }

                try {
                    let csrfToken = form.querySelector('input[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    let headers = { 
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    };
                    if (csrfToken) {
                        headers['X-CSRF-TOKEN'] = csrfToken;
                    }

                    let response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: headers
                    });

                    if (!response.ok) {
                        let errorMsg = 'Could not save comment.';
                        try {
                            let errJson = await response.json();
                            if (errJson.message) errorMsg = errJson.message;
                        } catch(err) {}
                        if (window.showToast) {
                            window.showToast(errorMsg, 'error');
                        }
                        return;
                    }

                    let currentChatHistory = document.getElementById('chat-history-' + itemId);
                    let countEl = document.getElementById('comment-count-' + itemId);

                    // Check if JSON response returned
                    let contentType = response.headers.get("content-type");
                    if (contentType && contentType.includes("application/json")) {
                        let data = await response.json();
                        if (data.success && data.comment) {
                            // Remove empty placeholder if present
                            let noCommentsEl = document.getElementById('no-comments-' + itemId);
                            if (noCommentsEl) {
                                noCommentsEl.remove();
                            }

                            // Compute initials
                            let nameParts = (data.comment.user_name || 'You').trim().split(' ').filter(Boolean);
                            let initials = '';
                            for (let p of nameParts) {
                                initials += p.charAt(0).toUpperCase();
                                if (initials.length >= 2) break;
                            }
                            if (!initials) initials = 'U';

                            // Append new bubble dynamically with smooth animation
                            let newBubble = document.createElement('div');
                            newBubble.className = 'comment-bubble-item flex justify-end gap-2.5 items-end animate-comment-in';
                            newBubble.innerHTML = `
                                <div class="max-w-[88%] sm:max-w-[80%]">
                                    <div class="flex items-center gap-1.5 mb-1 justify-end">
                                        <span class="text-[10px] font-bold text-slate-400">Just now</span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-blue-100/90 text-blue-700 border border-blue-200/70">You</span>
                                        <span class="text-xs font-bold text-slate-700">${data.comment.user_name || 'You'}</span>
                                    </div>
                                    <div class="p-3.5 rounded-lg text-[13px] sm:text-sm leading-relaxed transition-colors bg-blue-50/80 border border-blue-200/90 text-slate-800 rounded-tr-xs">
                                        <div class="rich-text-content m-0 font-medium">
                                            ${data.comment.body}
                                        </div>
                                    </div>
                                </div>
                                <div class="w-7 h-7 rounded-md bg-blue-100 text-blue-700 font-extrabold text-[11px] flex items-center justify-center shrink-0 border border-white" title="You">
                                    ${initials}
                                </div>
                            `;

                            if (currentChatHistory) {
                                currentChatHistory.appendChild(newBubble);
                                currentChatHistory.scrollTop = currentChatHistory.scrollHeight;
                            }

                            // Clear Editor
                            if (quill) {
                                quill.setText('');
                            } else {
                                let rawEl = document.querySelector('#' + editorId + ' .ql-editor');
                                if (rawEl) rawEl.innerHTML = '';
                            }
                            if (hiddenBody) hiddenBody.value = '';

                            // Increment counter
                            if (countEl) {
                                let curr = parseInt(countEl.textContent.trim()) || 0;
                                countEl.textContent = curr + 1;
                            }

                            if (window.showToast) {
                                window.showToast('Comment posted successfully!', 'success');
                            }
                            return;
                        }
                    }

                    // Fallback HTML parsing if response wasn't JSON
                    let text = await response.text();
                    let doc = new DOMParser().parseFromString(text, 'text/html');
                    let newChatHistory = doc.getElementById('chat-history-' + itemId);
                    
                    if (!newChatHistory) {
                        let templates = doc.querySelectorAll('template');
                        for (let t of templates) {
                            let found = t.content.getElementById('chat-history-' + itemId);
                            if (found) {
                                newChatHistory = found;
                                break;
                            }
                        }
                    }

                    if (newChatHistory && currentChatHistory) {
                        currentChatHistory.innerHTML = newChatHistory.innerHTML;
                        if (quill) {
                            quill.setText('');
                        }
                        if (hiddenBody) {
                            hiddenBody.value = '';
                        }
                        currentChatHistory.scrollTop = currentChatHistory.scrollHeight;
                        if (window.showToast) {
                            window.showToast('Comment posted!', 'success');
                        }
                    }

                } catch (error) {
                    console.error('Comment submission error:', error);
                    if (window.showToast) {
                        window.showToast('Connection error. Please try again.', 'error');
                    }
                } finally {
                    if (submitBtn) {
                        submitBtn.innerHTML = originalBtnHtml;
                        submitBtn.disabled = false;
                    }
                }
            };
        </script>
    @endonce
@endpush
