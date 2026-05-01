// ==========================================
// 1. POST INTERACTIONS (Likes & Comments)
// ==========================================

const REACTIONS = {
    love: { label: 'Love', icon: 'bi-heart-fill' },
    like: { label: 'Like', icon: 'bi-hand-thumbs-up-fill' },
    dislike: { label: 'Dislike', icon: 'bi-hand-thumbs-down-fill' },
    insightful: { label: 'Insightful', icon: 'bi-lightbulb-fill' },
    wow: { label: 'Wow', icon: 'bi-emoji-surprise-fill' }
};

let postViewerImages = [];
let postViewerIndex = 0;
let postViewerPostId = null;
let postImageViewerModalInstance = null;

function stripDuplicateIds(element) {
    element.querySelectorAll('[id]').forEach(child => child.removeAttribute('id'));
}

function sanitizeViewerComments(element) {
    element.querySelectorAll('.comment-reaction-picker, [id^="replyBox_"]').forEach(child => child.remove());
    element.querySelectorAll('button[onclick^="toggleReplyBox"]').forEach(child => child.remove());
    stripDuplicateIds(element);
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
}

function syncPostReactionCounts(postId, count) {
    document.querySelectorAll(`#likeCount_${postId}, [data-like-count="${postId}"]`).forEach(span => {
        span.textContent = count;
    });

    document.querySelectorAll(`#reactionSummaryCount_${postId}, [data-reaction-summary-count="${postId}"]`).forEach(span => {
        span.textContent = count;
    });

    if (String(postViewerPostId) === String(postId)) {
        const viewerReactionCount = document.getElementById('viewerReactionCount');
        if (viewerReactionCount) viewerReactionCount.textContent = count;
    }
}

function syncPostCommentCounts(postId, count) {
    document.querySelectorAll(`[data-comment-count="${postId}"]`).forEach(element => {
        element.innerHTML = `<i class="bi bi-chat-right-text text-primary me-1"></i>${count} comments`;
    });

    document.querySelectorAll(`[data-comment-button-count="${postId}"]`).forEach(element => {
        element.textContent = `(${count})`;
    });

    if (String(postViewerPostId) === String(postId)) {
        const viewerCommentCount = document.getElementById('viewerCommentCount');
        if (viewerCommentCount) viewerCommentCount.textContent = count;
    }
}

function updatePostReactionPickerDom(postId, picker, reactionType, isReacted, count) {
    const reaction = getReaction(reactionType, 'love');
    const btnElement = picker.querySelector('.reaction-toggle');
    if (!btnElement) return;

    btnElement.classList.toggle('is-reacted', isReacted);
    btnElement.classList.toggle('bg-primary', isReacted);
    btnElement.classList.toggle('text-white', isReacted);
    btnElement.classList.toggle('btn-primary', isReacted);
    btnElement.classList.toggle('btn-elegant', !isReacted);
    btnElement.dataset.reaction = reactionType;
    btnElement.innerHTML = `
        <i class="bi ${isReacted ? reaction.icon : 'bi-heart'} me-2"></i>
        <span class="reaction-label">${isReacted ? reaction.label : 'React'}</span>
        <span data-like-count="${postId}">${count}</span>
    `;
    updateReactionMenu(picker, reactionType, isReacted);
}

function syncPostReactionPickers(postId, reactionType, isReacted, count) {
    document.querySelectorAll('.reaction-picker').forEach(picker => {
        const postOption = Array.from(picker.querySelectorAll('.reaction-option')).find(option => {
            return (option.getAttribute('onclick') || '').includes(`reactToPost(${postId},`);
        });
        if (postOption) {
            updatePostReactionPickerDom(postId, picker, reactionType, isReacted, count);
        }
    });
}

function cloneViewerReactionPicker(postId, sourceCard) {
    const sourcePicker = sourceCard?.querySelector('.card-body > .d-flex .reaction-picker');
    const slot = document.getElementById('viewerReactionSlot');
    if (!slot) return;

    slot.innerHTML = '';
    if (!sourcePicker) return;

    const clone = sourcePicker.cloneNode(true);
    clone.classList.remove('flex-grow-1');
    clone.classList.add('viewer-reaction-picker');
    stripDuplicateIds(clone);

    const countSpan = clone.querySelector('.reaction-toggle span:last-child');
    if (countSpan) {
        countSpan.setAttribute('data-like-count', postId);
    }

    slot.appendChild(clone);
    bindReactionTrayHover(clone);
}

function bindReactionTrayHover(picker) {
    if (!picker || picker.dataset.hoverBound === '1' || !window.bootstrap) return;

    picker.dataset.hoverBound = '1';
    const toggle = picker.querySelector('.reaction-toggle');
    if (!toggle || window.matchMedia('(hover: none)').matches) return;

    let hideTimer = null;
    const dropdown = bootstrap.Dropdown.getOrCreateInstance(toggle);
    const showTray = () => {
        clearTimeout(hideTimer);
        dropdown.show();
    };
    const hideTray = () => {
        hideTimer = setTimeout(() => dropdown.hide(), 220);
    };

    picker.addEventListener('mouseenter', showTray);
    picker.addEventListener('mouseleave', hideTray);
    picker.addEventListener('focusin', showTray);
    picker.addEventListener('focusout', hideTray);
}

function bindReactionTrays(root = document) {
    root.querySelectorAll('.reaction-picker').forEach(bindReactionTrayHover);
}

function populateImageViewerPanel(postId) {
    const sourceCard = document.querySelector(`.post-card[data-post-id="${postId}"]`);
    const title = document.getElementById('viewerPostTitle');
    const reactionSummary = document.getElementById('viewerReactionSummary');
    const reactionCount = document.getElementById('viewerReactionCount');
    const commentCount = document.getElementById('viewerCommentCount');
    const commentsPanel = document.getElementById('viewerComments');

    if (!sourceCard) return;

    if (title) {
        title.textContent = sourceCard.dataset.postTitle || 'Campus update';
    }

    const sourceReactionCount = document.getElementById('reactionSummaryCount_' + postId)?.textContent || '0';
    const sourceCommentText = sourceCard.querySelector('.comment-toggle span')?.textContent || '(0)';
    const parsedCommentCount = sourceCommentText.replace(/[^\d]/g, '') || '0';

    if (reactionCount) reactionCount.textContent = sourceReactionCount;
    if (commentCount) commentCount.textContent = parsedCommentCount;
    if (reactionSummary) {
        reactionSummary.onclick = () => openReactionBreakdown(postId, sourceCard.dataset.postTitle || 'Campus update');
    }

    cloneViewerReactionPicker(postId, sourceCard);

    if (commentsPanel) {
        const sourceComments = document.getElementById('commentList_' + postId);
        commentsPanel.innerHTML = '';
        if (sourceComments && sourceComments.children.length > 0) {
            const clone = sourceComments.cloneNode(true);
            sanitizeViewerComments(clone);
            clone.classList.remove('mb-3');
            commentsPanel.append(...Array.from(clone.childNodes));
        } else {
            commentsPanel.innerHTML = '<p class="text-muted small text-center py-3 mb-0">No comments yet.</p>';
        }
    }
}

function submitViewerComment() {
    if (!postViewerPostId) return;
    submitComment(postViewerPostId, 'viewerCommentInput');
}

function setImageViewerBackdrop(image) {
    const viewerBody = document.querySelector('.image-viewer-body');
    if (!viewerBody || !image?.naturalWidth || !image?.naturalHeight) return;

    try {
        const canvas = document.createElement('canvas');
        const size = 48;
        canvas.width = size;
        canvas.height = size;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        if (!context) return;

        context.drawImage(image, 0, 0, size, size);
        const pixels = context.getImageData(0, 0, size, size).data;
        let red = 0;
        let green = 0;
        let blue = 0;
        let total = 0;

        for (let index = 0; index < pixels.length; index += 16) {
            const alpha = pixels[index + 3];
            if (alpha < 80) continue;

            red += pixels[index];
            green += pixels[index + 1];
            blue += pixels[index + 2];
            total += 1;
        }

        if (!total) return;

        const color = `rgb(${Math.round(red / total)}, ${Math.round(green / total)}, ${Math.round(blue / total)})`;
        viewerBody.style.setProperty('--viewer-image-color', color);
    } catch (error) {
        viewerBody.style.setProperty('--viewer-image-color', '#050505');
    }
}

function updatePostImageViewer() {
    const viewerImage = document.getElementById('postImageViewerImg');
    const viewerCount = document.getElementById('postImageViewerCount');
    const previousButton = document.querySelector('.image-viewer-prev');
    const nextButton = document.querySelector('.image-viewer-next');

    if (!viewerImage || postViewerImages.length === 0) return;

    viewerImage.onload = () => setImageViewerBackdrop(viewerImage);
    viewerImage.src = postViewerImages[postViewerIndex];
    if (viewerImage.complete) {
        setImageViewerBackdrop(viewerImage);
    }
    viewerCount.textContent = `${postViewerIndex + 1} of ${postViewerImages.length}`;
    viewerCount.classList.toggle('d-none', postViewerImages.length <= 1);
    previousButton?.classList.toggle('d-none', postViewerImages.length <= 1);
    nextButton?.classList.toggle('d-none', postViewerImages.length <= 1);
}

function openPostImageViewer(images, startIndex = 0, postId = null) {
    postViewerImages = Array.isArray(images) ? images : [images];
    postViewerIndex = Math.min(Math.max(startIndex, 0), postViewerImages.length - 1);
    postViewerPostId = postId;

    const viewerModal = document.getElementById('postImageViewerModal');
    if (!viewerModal || !window.bootstrap) return;

    postImageViewerModalInstance = bootstrap.Modal.getOrCreateInstance(viewerModal);
    updatePostImageViewer();
    if (postId !== null) {
        populateImageViewerPanel(postId);
    }
    postImageViewerModalInstance.show();
}

function showPreviousPostImage() {
    if (postViewerImages.length <= 1) return;
    postViewerIndex = (postViewerIndex - 1 + postViewerImages.length) % postViewerImages.length;
    updatePostImageViewer();
}

function showNextPostImage() {
    if (postViewerImages.length <= 1) return;
    postViewerIndex = (postViewerIndex + 1) % postViewerImages.length;
    updatePostImageViewer();
}

function getReaction(reactionType, fallback = 'love') {
    return REACTIONS[reactionType] || REACTIONS[fallback];
}

function updateReactionMenu(picker, reactionType, isReacted) {
    picker.querySelectorAll('.reaction-option').forEach(option => {
        option.classList.toggle('active', isReacted && option.getAttribute('onclick').includes(`'${reactionType}'`));
    });
}

function setPostReactionState(postId, picker, reactionType, isReacted, count) {
    syncPostReactionPickers(postId, reactionType, isReacted, count);
    syncPostReactionCounts(postId, count);
}

function renderReactionBreakdownRows(breakdown) {
    const entries = Object.entries(REACTIONS);
    const total = entries.reduce((sum, [key]) => sum + (parseInt(breakdown[key], 10) || 0), 0);

    if (total === 0) {
        return "<div class='text-center text-muted small py-3'>No reactions yet.</div>";
    }

    return entries.map(([key, reaction]) => {
        const count = parseInt(breakdown[key], 10) || 0;
        const percentage = total > 0 ? Math.round((count / total) * 100) : 0;

        return `
            <div class="reaction-breakdown-row">
                <div class="reaction-breakdown-label">
                    <span class="reaction-breakdown-icon"><i class="bi ${reaction.icon}"></i></span>
                    <span>${reaction.label}</span>
                </div>
                <div class="reaction-breakdown-meter">
                    <span style="width: ${percentage}%"></span>
                </div>
                <strong>${count}</strong>
            </div>
        `;
    }).join('');
}

function openReactionBreakdown(postId, postTitle = 'Post') {
    const modal = document.getElementById('reactionBreakdownModal');
    const title = document.getElementById('reactionBreakdownTitle');
    const list = document.getElementById('reactionBreakdownList');
    if (!modal || !list || !window.bootstrap) return;

    if (title) {
        title.textContent = postTitle;
    }

    list.innerHTML = "<div class='text-center text-muted small py-3'>Loading reactions...</div>";
    bootstrap.Modal.getOrCreateInstance(modal).show();

    fetch(`api/reactions.php?target=post&target_id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                list.innerHTML = `<div class='text-center text-danger small py-3'>${data.message || 'Unable to load reactions.'}</div>`;
                return;
            }

            list.innerHTML = renderReactionBreakdownRows(data.breakdown || {});
        })
        .catch(() => {
            list.innerHTML = "<div class='text-center text-danger small py-3'>Unable to connect to the API.</div>";
        });
}

function setCommentReactionState(commentId, picker, reactionType, isReacted, count) {
    const reaction = getReaction(reactionType, 'like');
    const btnElement = picker.querySelector('.reaction-toggle');

    btnElement.classList.toggle('is-reacted', isReacted);
    btnElement.classList.toggle('text-primary', isReacted);
    btnElement.classList.toggle('text-muted', !isReacted);
    btnElement.dataset.reaction = reactionType;
    btnElement.innerHTML = `
        <i class="bi ${isReacted ? reaction.icon : 'bi-hand-thumbs-up'}"></i>
        <span class="reaction-label">${isReacted ? reaction.label : 'React'}</span>
        <span id="commentLike_${commentId}">${count}</span>
    `;
    updateReactionMenu(picker, reactionType, isReacted);
}

function sendReaction(method, body, onSuccess, onError) {
    fetch('api/reactions.php', {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success && (data.message || '').toLowerCase().includes('authentication')) {
                alert('Your session expired. Please log in again.');
                window.location.reload();
                return;
            }

            if (!data.success) {
                onError();
                return;
            }

            const serverCount = parseInt(data.count, 10);
            onSuccess(Number.isNaN(serverCount) ? null : serverCount);
        })
        .catch(onError);
}

function reactToPost(postId, optionElement, reactionType) {
    const picker = optionElement.closest('.reaction-picker');
    const btnElement = picker.querySelector('.reaction-toggle');
    const wasReacted = btnElement.classList.contains('is-reacted');
    const previousReaction = btnElement.dataset.reaction || 'love';
    const countSpan = document.getElementById('likeCount_' + postId) || document.querySelector(`[data-like-count="${postId}"]`);
    const previousCount = parseInt(countSpan.innerText, 10) || 0;
    const isRemoving = wasReacted && previousReaction === reactionType;
    const nextCount = isRemoving ? Math.max(0, previousCount - 1) : (wasReacted ? previousCount : previousCount + 1);
    const action = isRemoving ? 'unlike' : 'like';

    setPostReactionState(postId, picker, reactionType, !isRemoving, nextCount);

    sendReaction(
        isRemoving ? 'DELETE' : 'POST',
        { target: 'post', target_id: postId, reaction: reactionType },
        serverCount => {
            if (serverCount !== null) {
                setPostReactionState(postId, picker, reactionType, !isRemoving, serverCount);
            }
        },
        () => setPostReactionState(postId, picker, previousReaction, wasReacted, previousCount)
    );
}

// Handle Submitting a Main Top-Level Comment
function submitComment(postId, inputId = null) {
    const input = document.getElementById(inputId || ('commentInput_' + postId));
    if (!input) return;

    const commentText = input.value.trim();

    if (commentText === "") return;

    fetch('api/comments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId, comment_text: commentText })
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success && (data.message || '').toLowerCase().includes('authentication')) {
                alert("Your session expired. Please log in again.");
                window.location.reload();
            } else if (data.success) {
                const noCommentMsg = document.getElementById('noCommentMsg_' + postId);
                if (noCommentMsg) noCommentMsg.remove();

                const commentList = document.getElementById('commentList_' + postId);
                if (!commentList) return;

                const newDiv = document.createElement('div');
                newDiv.className = 'mb-3';

                const commentId = data.id;
                const safeStudentName = escapeHtml(data.student_name || 'Student');
                const safeCommentText = escapeHtml(commentText);

                newDiv.innerHTML = `
                    <div class='bg-white rounded-4 border px-3 py-2 shadow-sm'>
                        <span class='fw-bold small text-dark'>${safeStudentName}</span>
                        <p class='small text-muted mb-0'>${safeCommentText}</p>
                    </div>
                    <div class='d-flex gap-3 align-items-center mb-2 mt-1 ps-2'>
                        <div class='dropup reaction-picker comment-reaction-picker'>
                            <button class='btn btn-link p-0 text-muted small text-decoration-none reaction-toggle' data-reaction='like' data-bs-toggle='dropdown' aria-expanded='false' style='font-size: 0.8rem;'><i class='bi bi-hand-thumbs-up'></i> <span class='reaction-label'>React</span> <span id='commentLike_${commentId}'>0</span></button>
                            ${renderReactionMenu(commentId)}
                        </div>
                        <button class='btn btn-link p-0 text-muted small text-decoration-none' style='font-size: 0.8rem;' onclick='toggleReplyBox(${commentId})'>Reply</button>
                    </div>
                    <div id='replyBox_${commentId}' class='d-none mb-3'>
                        <div class='input-group rounded-pill overflow-hidden border shadow-sm input-group-sm'>
                            <input type='text' id='replyInput_${commentId}' class='form-control border-0 ps-3' placeholder='Write a reply...'>
                            <button class='btn btn-primary px-3' onclick='submitReply(${postId}, ${commentId})'>Post</button>
                        </div>
                    </div>
                    <div class='ms-4 ps-3 border-start border-2 border-primary border-opacity-25' id='replyList_${commentId}'></div>
                `;

                commentList.appendChild(newDiv);
                bindReactionTrays(newDiv);
                input.value = "";

                const currentCount = parseInt(document.querySelector(`[data-comment-button-count="${postId}"]`)?.textContent.replace(/[^\d]/g, ''), 10) || 0;
                syncPostCommentCounts(postId, currentCount + 1);

                if (String(postViewerPostId) === String(postId)) {
                    populateImageViewerPanel(postId);
                }
            } else {
                alert("An error occurred while posting your comment.");
            }
        });
}

// Toggle the hidden reply input box
function toggleReplyBox(commentId) {
    const box = document.getElementById('replyBox_' + commentId);
    box.classList.toggle('d-none');
}

function renderReactionMenu(commentId) {
    return `
        <div class='dropdown-menu reaction-menu shadow-sm'>
            ${Object.entries(REACTIONS).map(([key, reaction]) => `
                <button class='dropdown-item reaction-option' type='button' onclick="reactToComment(${commentId}, this, '${key}')">
                    <i class='bi ${reaction.icon}'></i><span>${reaction.label}</span>
                </button>
            `).join('')}
        </div>
    `;
}

function reactToComment(commentId, optionElement, reactionType) {
    const picker = optionElement.closest('.reaction-picker');
    const btnElement = picker.querySelector('.reaction-toggle');
    const wasReacted = btnElement.classList.contains('is-reacted');
    const previousReaction = btnElement.dataset.reaction || 'like';
    const countSpan = document.getElementById('commentLike_' + commentId);
    const previousCount = parseInt(countSpan.innerText, 10) || 0;
    const isRemoving = wasReacted && previousReaction === reactionType;
    const nextCount = isRemoving ? Math.max(0, previousCount - 1) : (wasReacted ? previousCount : previousCount + 1);
    const action = isRemoving ? 'unlike' : 'like';

    setCommentReactionState(commentId, picker, reactionType, !isRemoving, nextCount);

    sendReaction(
        isRemoving ? 'DELETE' : 'POST',
        { target: 'comment', target_id: commentId, reaction: reactionType },
        serverCount => {
            if (serverCount !== null) {
                setCommentReactionState(commentId, picker, reactionType, !isRemoving, serverCount);
            }
        },
        () => setCommentReactionState(commentId, picker, previousReaction, wasReacted, previousCount)
    );
}

// Handle Submitting a Reply to a Comment (Multiple Replies Allowed)
function submitReply(postId, parentId) {
    const input = document.getElementById('replyInput_' + parentId);
    const replyText = input.value.trim();

    if (replyText === "") return;

    fetch('api/comments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId, parent_id: parentId, comment_text: replyText })
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success && (data.message || '').toLowerCase().includes('authentication')) {
                alert("Your session expired. Please log in again.");
                window.location.reload();
            } else if (data.success) {
                // Notice we DO NOT hide the reply box here anymore, allowing infinite replies

                const replyList = document.getElementById('replyList_' + parentId);
                const newDiv = document.createElement('div');
                newDiv.className = 'mb-2';

                const replyId = data.id;

                newDiv.innerHTML = `
                    <div class='bg-white rounded-4 border px-3 py-2 shadow-sm'>
                        <span class='fw-bold small text-dark'>${data.student_name}</span>
                        <p class='small text-muted mb-0'>${replyText}</p>
                    </div>
                    <div class='dropup reaction-picker comment-reaction-picker mt-1 ps-2'>
                        <button class='btn btn-link p-0 text-muted small text-decoration-none reaction-toggle' data-reaction='like' data-bs-toggle='dropdown' aria-expanded='false' style='font-size: 0.75rem;'><i class='bi bi-hand-thumbs-up'></i> <span class='reaction-label'>React</span> <span id='commentLike_${replyId}'>0</span></button>
                        ${renderReactionMenu(replyId)}
                    </div>
                `;

                replyList.appendChild(newDiv);
                bindReactionTrays(newDiv);
                input.value = ""; // Clear input for the next reply
            } else {
                alert("An error occurred while posting your reply.");
            }
        });
}


// ==========================================
// 2. DOM LOADED & GLOBAL LISTENERS
// ==========================================
document.addEventListener('DOMContentLoaded', function () {
    if (window.location.hash === '#feedContainer' && window.history?.replaceState) {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }

    // --- Feed Filter Pill Logic ---
    const filterBtns = document.querySelectorAll('.filter-pill');
    const postCards = document.querySelectorAll('.post-card');
    const noResultsMsg = document.getElementById('noResultsMsg');
    const feedSearch = document.getElementById('feedSearch');
    const sdgFilter = document.getElementById('sdgFilter');
    const feedResultCount = document.getElementById('feedResultCount');
    const resetFeedFilters = document.getElementById('resetFeedFilters');

    function applyFeedFilters() {
        const activeFilter = document.querySelector('.filter-pill.active')?.getAttribute('data-filter') || 'all';
        const activeSdg = sdgFilter?.value || 'all';
        const searchValue = (feedSearch?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        postCards.forEach(card => {
            const category = card.getAttribute('data-category');
            const sdgs = (card.getAttribute('data-sdgs') || '').split(',').filter(Boolean);
            const searchableText = card.getAttribute('data-search') || '';
            const matchesCategory = activeFilter === 'all' || activeFilter === category;
            const matchesSdg = activeSdg === 'all' || sdgs.includes(activeSdg);
            const matchesSearch = searchValue === '' || searchableText.includes(searchValue);

            if (matchesCategory && matchesSdg && matchesSearch) {
                card.style.display = 'block';
                card.style.animation = 'fadeIn 0.4s ease forwards';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (noResultsMsg) {
            noResultsMsg.classList.toggle('d-none', visibleCount !== 0);
        }

        if (feedResultCount) {
            feedResultCount.textContent = `${visibleCount} showing`;
        }

    }

    if (filterBtns.length > 0) {
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                applyFeedFilters();
            });
        });
    }

    if (feedSearch) {
        feedSearch.addEventListener('input', applyFeedFilters);
    }

    if (sdgFilter) {
        sdgFilter.addEventListener('change', applyFeedFilters);
    }

    if (resetFeedFilters) {
        resetFeedFilters.addEventListener('click', function () {
            filterBtns.forEach(btn => btn.classList.toggle('active', btn.getAttribute('data-filter') === 'all'));
            if (sdgFilter) sdgFilter.value = 'all';
            if (feedSearch) feedSearch.value = '';
            applyFeedFilters();
        });
    }

    // --- Admin Event Date Toggles ---
    const postTypeSelect = document.getElementById('postTypeSelect');
    if (postTypeSelect) {
        postTypeSelect.addEventListener('change', function () {
            var eventDateContainer = document.getElementById('eventDateContainer');
            if (this.value === 'event') {
                eventDateContainer.style.display = 'block';
            } else {
                eventDateContainer.style.display = 'none';
            }
        });
    }

    const postImageInput = document.getElementById('postImageInput');
    const postImagePreview = document.getElementById('postImagePreview');
    const newPostModal = document.getElementById('newPostModal');

    function clearPostImagePreview() {
        if (postImagePreview) {
            postImagePreview.innerHTML = '';
            postImagePreview.classList.add('d-none');
            postImagePreview.classList.remove('is-multiple');
        }
    }

    if (postImageInput && postImagePreview) {
        postImageInput.addEventListener('change', function () {
            clearPostImagePreview();

            const files = Array.from(this.files || []).filter(file => file.type.startsWith('image/'));
            if (files.length === 0) return;

            postImagePreview.classList.remove('d-none');
            postImagePreview.classList.toggle('is-multiple', files.length > 1);

            files.forEach((file, index) => {
                const previewItem = document.createElement('div');
                previewItem.className = 'post-upload-preview-item';

                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = `Selected image ${index + 1}`;
                image.onload = () => URL.revokeObjectURL(image.src);

                previewItem.appendChild(image);
                postImagePreview.appendChild(previewItem);
            });

            if (files.length > 1) {
                const countBadge = document.createElement('div');
                countBadge.className = 'post-upload-preview-count';
                countBadge.textContent = `${files.length} images selected`;
                postImagePreview.appendChild(countBadge);
            }
        });
    }

    if (newPostModal) {
        newPostModal.addEventListener('hidden.bs.modal', function () {
            if (postImageInput) postImageInput.value = '';
            clearPostImagePreview();
        });
    }

    const postImageViewerModal = document.getElementById('postImageViewerModal');
    if (postImageViewerModal) {
        postImageViewerModal.addEventListener('hidden.bs.modal', function () {
            const viewerImage = document.getElementById('postImageViewerImg');
            if (viewerImage) viewerImage.src = '';
            postViewerImages = [];
            postViewerIndex = 0;
            postViewerPostId = null;
            const viewerReactionSlot = document.getElementById('viewerReactionSlot');
            const viewerComments = document.getElementById('viewerComments');
            if (viewerReactionSlot) viewerReactionSlot.innerHTML = '';
            if (viewerComments) viewerComments.innerHTML = '';
        });
    }

    document.addEventListener('keydown', function (event) {
        const viewerIsOpen = postImageViewerModal?.classList.contains('show');
        if (!viewerIsOpen) return;

        if (event.key === 'ArrowLeft') {
            showPreviousPostImage();
        } else if (event.key === 'ArrowRight') {
            showNextPostImage();
        }
    });

    bindReactionTrays();

    const editPostType = document.getElementById('editPostType');
    if (editPostType) {
        editPostType.addEventListener('change', function () {
            var editEventDateContainer = document.getElementById('editEventDateContainer');
            if (this.value === 'event') {
                editEventDateContainer.style.display = 'block';
            } else {
                editEventDateContainer.style.display = 'none';
            }
        });
    }

    function updateSdgDropdownSummary(dropdown) {
        const summaryId = dropdown.getAttribute('data-summary-target');
        const summary = summaryId ? document.getElementById(summaryId) : null;
        if (!summary) return;

        const checked = Array.from(dropdown.querySelectorAll('input[name="sdg_indicator[]"]:checked'))
            .map(input => `SDG ${input.value}`);

        if (checked.length === 0) {
            summary.textContent = 'Select SDGs';
        } else if (checked.length <= 2) {
            summary.textContent = checked.join(', ');
        } else {
            summary.textContent = `${checked.length} SDGs selected`;
        }
    }

    document.querySelectorAll('.sdg-checkbox-dropdown').forEach(dropdown => {
        dropdown.querySelectorAll('input[name="sdg_indicator[]"]').forEach(input => {
            input.addEventListener('change', () => updateSdgDropdownSummary(dropdown));
        });
        updateSdgDropdownSummary(dropdown);
    });

    // --- Bootstrap Tooltips ---
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // --- Admin Edit Modals ---
    const editPostModal = document.getElementById('editPostModal');
    if (editPostModal) {
        editPostModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            document.getElementById('editPostId').value = button.getAttribute('data-id');
            document.getElementById('editPostTitle').value = button.getAttribute('data-title');
            document.getElementById('editPostContent').value = button.getAttribute('data-content');
            const sdgMenu = document.getElementById('editSdgIndicator');
            if (sdgMenu) {
                let selectedSdgs;
                try {
                    const rawSdg = button.getAttribute('data-sdg') || '[4]';
                    const parsedSdg = JSON.parse(rawSdg);
                    selectedSdgs = Array.isArray(parsedSdg) ? parsedSdg.map(String) : [String(parsedSdg)];
                } catch (error) {
                    selectedSdgs = [button.getAttribute('data-sdg') || '4'];
                }

                sdgMenu.querySelectorAll('input[name="sdg_indicator[]"]').forEach(input => {
                    input.checked = selectedSdgs.includes(input.value);
                });

                const dropdown = sdgMenu.closest('.sdg-checkbox-dropdown');
                if (dropdown) updateSdgDropdownSummary(dropdown);
            }

            const type = button.getAttribute('data-type');
            document.getElementById('editPostType').value = type;
            const visibilitySelect = document.getElementById('editPostVisibility');
            if (visibilitySelect) {
                visibilitySelect.value = button.getAttribute('data-visibility') || 'public';
            }

            const editEventDateContainer = document.getElementById('editEventDateContainer');
            if (type === 'event') {
                editEventDateContainer.style.display = 'block';
                document.getElementById('editEventDate').value = button.getAttribute('data-event-date');
            } else {
                editEventDateContainer.style.display = 'none';
                document.getElementById('editEventDate').value = '';
            }
        });
    }

    const editBulletinModal = document.getElementById('editBulletinModal');
    if (editBulletinModal) {
        editBulletinModal.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            document.getElementById('editXmlId').value = button.getAttribute('data-id');
            document.getElementById('editXmlCategory').value = button.getAttribute('data-category');
            document.getElementById('editXmlTitle').value = button.getAttribute('data-title');
            document.getElementById('editXmlDescription').value = button.getAttribute('data-description');
        });
    }

    // --- Admin API Forms ---
    function getFormValue(formData, key) {
        return (formData.get(key) || '').toString().trim();
    }

    function getSelectedSdgs(formData) {
        return formData.getAll('sdg_indicator[]').map(value => parseInt(value, 10)).filter(Boolean);
    }

    function requireSdgSelection(form) {
        const hasSdgInputs = form.querySelector('input[name="sdg_indicator[]"]');
        if (!hasSdgInputs) return true;

        const checkedSdgs = form.querySelectorAll('input[name="sdg_indicator[]"]:checked');
        if (checkedSdgs.length > 0) return true;

        Swal.fire({
            icon: 'warning',
            title: 'Select an SDG',
            text: 'Please choose at least one SDG indicator before saving.',
            confirmButtonColor: '#0f172a',
            heightAuto: false
        });
        return false;
    }

    function handleApiResult(data, successUrl = 'admin.php?success=1') {
        if (!data.success) {
            Swal.fire({
                icon: 'error',
                title: 'Action failed',
                text: data.message || 'Please try again.',
                confirmButtonColor: '#dc3545',
                heightAuto: false
            });
            return;
        }

        window.location.href = successUrl;
    }

    function submitJsonForm(form, endpoint, method, buildBody, successUrl = 'admin.php?success=1') {
        if (!form) return;

        form.addEventListener('submit', event => {
            event.preventDefault();
            if (!requireSdgSelection(form)) return;

            const submitButton = form.querySelector('[type="submit"]');
            const originalText = submitButton?.innerHTML;
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = 'Saving...';
            }

            fetch(endpoint, {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(buildBody(new FormData(form)))
            })
                .then(response => response.json())
                .then(data => handleApiResult(data, successUrl))
                .catch(() => handleApiResult({ success: false, message: 'Unable to connect to the API.' }))
                .finally(() => {
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                    }
                });
        });
    }

    const newPostForm = document.getElementById('newPostForm');
    if (newPostForm) {
        newPostForm.addEventListener('submit', event => {
            event.preventDefault();
            if (!requireSdgSelection(newPostForm)) return;

            const submitButton = newPostForm.querySelector('[type="submit"]');
            const originalText = submitButton?.innerHTML;
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = 'Publishing...';
            }

            fetch('api/posts.php', {
                method: 'POST',
                body: new FormData(newPostForm)
            })
                .then(response => response.json())
                .then(data => handleApiResult(data, 'admin.php?success=1'))
                .catch(() => handleApiResult({ success: false, message: 'Unable to connect to the API.' }))
                .finally(() => {
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                    }
                });
        });
    }

    submitJsonForm(
        document.getElementById('addStudentForm'),
        'api/students.php',
        'POST',
        formData => ({
            first_name: getFormValue(formData, 'first_name'),
            last_name: getFormValue(formData, 'last_name'),
            username: getFormValue(formData, 'username'),
            email: getFormValue(formData, 'email'),
            year_level: getFormValue(formData, 'year_level'),
            section: getFormValue(formData, 'section'),
            password: formData.get('password') || ''
        })
    );

    submitJsonForm(
        document.getElementById('editStudentForm'),
        'api/students.php',
        'PUT',
        formData => ({
            id: parseInt(formData.get('edit_user_id'), 10),
            first_name: getFormValue(formData, 'edit_firstname'),
            last_name: getFormValue(formData, 'edit_lastname'),
            username: getFormValue(formData, 'edit_username'),
            email: getFormValue(formData, 'edit_email'),
            year_level: getFormValue(formData, 'edit_year'),
            section: getFormValue(formData, 'edit_section'),
            password: formData.get('edit_password') || ''
        })
    );

    submitJsonForm(
        document.getElementById('editPostForm'),
        'api/posts.php',
        'PUT',
        formData => ({
            id: parseInt(formData.get('edit_id'), 10),
            title: getFormValue(formData, 'title'),
            content: getFormValue(formData, 'content'),
            type: getFormValue(formData, 'type'),
            visibility: getFormValue(formData, 'visibility') || 'public',
            event_date: getFormValue(formData, 'event_date'),
            sdg_indicator: getSelectedSdgs(formData)
        })
    );

    submitJsonForm(
        document.getElementById('bulletinForm'),
        'api/bulletins.php',
        'POST',
        formData => ({
            category: getFormValue(formData, 'xml_category'),
            title: getFormValue(formData, 'xml_title'),
            description: getFormValue(formData, 'xml_description')
        }),
        'admin.php?xml_success=1'
    );

    submitJsonForm(
        document.getElementById('editBulletinForm'),
        'api/bulletins.php',
        'PUT',
        formData => ({
            id: getFormValue(formData, 'edit_xml_id'),
            category: getFormValue(formData, 'xml_category'),
            title: getFormValue(formData, 'xml_title'),
            description: getFormValue(formData, 'xml_description')
        }),
        'admin.php?xml_success=1'
    );

    // --- Admin DataTables ---
    if (window.jQuery && $.fn.DataTable) {
        if ($('#publicationsTable').length) {
            $('#publicationsTable').DataTable({
                "pageLength": 5,
                "lengthChange": false,
                "ordering": false,
                "info": true,
                "language": {
                    "search": "",
                    "searchPlaceholder": "Search records...",
                    "emptyTable": "No publications found. Create one to get started."
                }
            });
        }

        if ($('#bulletinsTable').length) {
            $('#bulletinsTable').DataTable({
                "pageLength": 3,
                "lengthChange": false,
                "ordering": false,
                "info": true,
                "language": {
                    "search": "",
                    "searchPlaceholder": "Search alerts...",
                    "emptyTable": "No urgent bulletins currently active."
                }
            });
        }
    }
});


// ==========================================
// 3. SWEETALERT UTILITIES
// ==========================================

function confirmLogout(event) {
    event.preventDefault();
    Swal.fire({
        title: 'Sign out?',
        text: "You are about to securely end your session.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0f172a',
        cancelButtonColor: '#dc3545',
        confirmButtonText: 'Yes, log me out',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: { popup: 'rounded-4' }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api/auth.php', { method: 'DELETE' })
                .then(() => {
                    Swal.fire({
                        title: 'Logged out',
                        icon: 'success',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1200
                    }).then(() => {
                        window.location.href = 'login.php';
                    });
                })
                .catch(() => {
                    window.location.href = 'login.php';
                });
        }
    })
}

function confirmDelete(deleteUrl, itemType) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This " + itemType + " will be permanently deleted. This action cannot be undone.",
        icon: 'error',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete it!',
        reverseButtons: true,
        customClass: { popup: 'rounded-4' }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(deleteUrl, { method: 'DELETE' })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete failed',
                            text: data.message || 'Please try again.',
                            confirmButtonColor: '#dc3545',
                            heightAuto: false
                        });
                        return;
                    }

                    window.location.href = 'admin.php?deleted=1';
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Delete failed',
                        text: 'Unable to connect to the API.',
                        confirmButtonColor: '#dc3545',
                        heightAuto: false
                    });
                });
        }
    })
}

function confirmApprove(studentId, username) {
    Swal.fire({
        title: 'Approve student?',
        text: username + ' will be allowed to access the student portal.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, approve',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: { popup: 'rounded-4' }
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api/students.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'approve', id: studentId })
            })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Approval failed',
                            text: data.message || 'Please try again.',
                            confirmButtonColor: '#dc3545',
                            heightAuto: false
                        });
                        return;
                    }

                    window.location.href = 'admin.php?approved=1';
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Approval failed',
                        text: 'Unable to connect to the API.',
                        confirmButtonColor: '#dc3545',
                        heightAuto: false
                    });
                });
        }
    })
}


// ==========================================
// 4. SMART SCROLL MEMORY
// ==========================================
window.addEventListener('beforeunload', function () {
    sessionStorage.setItem('scrollPosition', window.scrollY);
});

window.addEventListener('load', function () {
    if (sessionStorage.getItem('scrollPosition') !== null) {
        window.scrollTo(0, parseInt(sessionStorage.getItem('scrollPosition')));
        sessionStorage.removeItem('scrollPosition');
    }
});
