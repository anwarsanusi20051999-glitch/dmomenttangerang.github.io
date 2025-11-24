// Collection Detail Page - JavaScript

let currentImageIndex = 0;
let allImages = [];

// ============================================
// LOAD COLLECTION GALLERY
// ============================================
async function loadCollectionGallery() {
    try {
        const response = await fetch(`includes/api.php?action=get-collection-images&item_id=${ITEM_ID}`);
        const data = await response.json();
        
        if (!data.success) {
            console.error('Failed to load images:', data.message);
            showEmptyState();
            return;
        }
        
        allImages = data.images || [];
        renderGallery();
    } catch (error) {
        console.error('Error loading gallery:', error);
        showEmptyState();
    }
}

// ============================================
// RENDER GALLERY
// ============================================
function renderGallery() {
    const galleryGrid = document.getElementById('galleryGrid');
    
    if (!galleryGrid) return;
    
    if (allImages.length === 0) {
        showEmptyState();
        return;
    }
    
    galleryGrid.innerHTML = '';
    
    allImages.forEach((image, index) => {
        const card = document.createElement('div');
        card.className = IS_ADMIN ? 'gallery-image-card admin-mode' : 'gallery-image-card';
        card.style.animationDelay = (index * 0.1) + 's';
        
        const imageUrl = `assets/uploads/${image.filename}`;
        
        card.innerHTML = `
            <div class="gallery-image-wrapper">
                <img src="${imageUrl}" alt="Gallery image" onclick="openImageModal(${index})">
                ${IS_ADMIN ? `
                    <div class="admin-image-overlay">
                        <button class="admin-btn-small admin-btn-edit" onclick="editImageCaption(${image.id})">✏️ Edit</button>
                        <button class="admin-btn-small admin-btn-delete" onclick="deleteImageConfirm(${image.id})">🗑️ Hapus</button>
                    </div>
                ` : ''}
            </div>
            ${image.caption ? `<div class="gallery-caption"><p>${escapeHtml(image.caption)}</p></div>` : ''}
        `;
        
        galleryGrid.appendChild(card);
    });
}

// ============================================
// IMAGE MODAL
// ============================================
function openImageModal(index) {
    currentImageIndex = index;
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    
    if (!modal) return;
    
    const image = allImages[index];
    modalImg.src = `assets/uploads/${image.filename}`;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Update button states
    prevBtn.disabled = index === 0;
    nextBtn.disabled = index === allImages.length - 1;
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

function prevImage() {
    if (currentImageIndex > 0) {
        openImageModal(currentImageIndex - 1);
    }
}

function nextImage() {
    if (currentImageIndex < allImages.length - 1) {
        openImageModal(currentImageIndex + 1);
    }
}

// ============================================
// ADMIN: EDIT & DELETE
// ============================================
async function editImageCaption(imageId) {
    const caption = prompt('Edit caption:', allImages.find(img => img.id === imageId)?.caption || '');
    
    if (caption === null) return;
    
    const formData = new FormData();
    formData.append('image_id', imageId);
    formData.append('caption', caption);
    
    try {
        const response = await fetch('includes/api.php?action=update-image-caption', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ Caption updated!', 'success');
            loadCollectionGallery();
        } else {
            showNotification('❌ Failed: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Error updating caption', 'error');
    }
}

function deleteImageConfirm(imageId) {
    if (!confirm('⚠️ Delete this image? This cannot be undone.')) return;
    
    deleteImage(imageId);
}

async function deleteImage(imageId) {
    const formData = new FormData();
    formData.append('image_id', imageId);
    
    try {
        const response = await fetch('includes/api.php?action=delete-image', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ Image deleted!', 'success');
            loadCollectionGallery();
        } else {
            showNotification('❌ Failed: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Error deleting image', 'error');
    }
}

// ============================================
// ADMIN: LOAD IMAGE LIST
// ============================================
function loadAdminImageList() {
    const adminImageList = document.getElementById('adminImageList');
    if (!adminImageList) return;
    
    if (allImages.length === 0) {
        adminImageList.innerHTML = '<p style="color: #999;">No images yet. Upload your first image below.</p>';
        return;
    }
    
    let html = '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 1rem;">';
    
    allImages.forEach((image, index) => {
        html += `
            <div style="position: relative; border-radius: 8px; overflow: hidden; background: #f5f5f5;">
                <img src="assets/uploads/${image.filename}" alt="" style="width: 100%; height: 100px; object-fit: cover;">
                <div style="position: absolute; top: 5px; right: 5px; background: rgba(0,0,0,0.7); color: white; padding: 3px 6px; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">#${index + 1}</div>
            </div>
        `;
    });
    
    html += '</div>';
    adminImageList.innerHTML = html;
}

// ============================================
// COLLECTION EDIT (INLINE)
// ============================================
function editCollectionTitle(element) {
    if (!IS_ADMIN) return;
    
    const currentText = element.textContent;
    const input = document.createElement('input');
    input.type = 'text';
    input.value = currentText;
    input.style.cssText = 'font-family: "Playfair Display", serif; font-size: 3rem; font-weight: 700; color: #C9A98E; border: 2px solid #C9A98E; border-radius: 8px; padding: 10px; width: 100%;';
    
    element.textContent = '';
    element.appendChild(input);
    input.focus();
    input.select();
    
    function saveTitle() {
        const newTitle = input.value.trim();
        if (newTitle && newTitle !== currentText) {
            saveCollectionTitle(newTitle);
        } else {
            element.textContent = currentText;
        }
    }
    
    input.addEventListener('blur', saveTitle);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') saveTitle();
        if (e.key === 'Escape') {
            element.textContent = currentText;
        }
    });
}

function editCollectionDescription(element) {
    if (!IS_ADMIN) return;
    
    const currentText = element.textContent;
    const textarea = document.createElement('textarea');
    textarea.value = currentText;
    textarea.style.cssText = 'font-family: "Poppins", sans-serif; font-size: 1.05rem; color: #8B8B8B; border: 2px solid #C9A98E; border-radius: 8px; padding: 10px; width: 100%; min-height: 100px; line-height: 1.8;';
    
    element.textContent = '';
    element.appendChild(textarea);
    textarea.focus();
    textarea.select();
    
    function saveDesc() {
        const newDesc = textarea.value.trim();
        if (newDesc && newDesc !== currentText) {
            saveCollectionDescription(newDesc);
        } else {
            element.textContent = currentText;
        }
    }
    
    textarea.addEventListener('blur', saveDesc);
    textarea.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            element.textContent = currentText;
        }
    });
}

async function saveCollectionTitle(title) {
    const formData = new FormData();
    formData.append('item_id', ITEM_ID);
    formData.append('title', title);
    
    try {
        const response = await fetch('includes/api.php?action=update-collection', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ Title updated!', 'success');
            document.querySelector('.collection-title').textContent = title;
        } else {
            showNotification('❌ Failed: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Error updating title', 'error');
    }
}

async function saveCollectionDescription(description) {
    const formData = new FormData();
    formData.append('item_id', ITEM_ID);
    formData.append('description', description);
    
    try {
        const response = await fetch('includes/api.php?action=update-collection', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        
        if (data.success) {
            showNotification('✅ Description updated!', 'success');
            document.querySelector('.collection-description').textContent = description;
        } else {
            showNotification('❌ Failed: ' + data.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('❌ Error updating description', 'error');
    }
}

// ============================================
// UTILITY FUNCTIONS
// ============================================
function showEmptyState() {
    const galleryGrid = document.getElementById('galleryGrid');
    if (galleryGrid) {
        galleryGrid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: #999;"><p style="font-size: 1.1rem;">No images in this collection yet.</p></div>';
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        padding: 1rem 1.5rem;
        border-radius: 6px;
        font-size: 0.95rem;
        z-index: 3000;
        animation: slideInUp 0.3s ease;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    `;
    
    if (type === 'success') {
        notification.style.background = '#4CAF50';
        notification.style.color = 'white';
    } else if (type === 'error') {
        notification.style.background = '#f44336';
        notification.style.color = 'white';
    } else {
        notification.style.background = '#2196F3';
        notification.style.color = 'white';
    }
    
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================
// EVENT LISTENERS
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    // Modal controls
    const modal = document.getElementById('imageModal');
    const closeBtn = document.querySelector('.close-modal');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    
    if (closeBtn) closeBtn.addEventListener('click', closeImageModal);
    if (prevBtn) prevBtn.addEventListener('click', prevImage);
    if (nextBtn) nextBtn.addEventListener('click', nextImage);
    
    // Close on outside click
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeImageModal();
        });
    }
    
    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (!modal || !modal.classList.contains('active')) return;
        if (e.key === 'ArrowLeft') prevImage();
        if (e.key === 'ArrowRight') nextImage();
        if (e.key === 'Escape') closeImageModal();
    });
    
    // Load gallery
    loadCollectionGallery();
});
