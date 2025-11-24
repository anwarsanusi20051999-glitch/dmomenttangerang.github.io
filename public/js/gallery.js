/**
 * gallery.js
 * JavaScript untuk zigzag gallery dan modal zoom
 * Features:
 * - Zigzag layout (kiri-kanan berselang)
 * - Modal zoom saat klik foto
 * - Responsive mobile
 * - Fade-in animation
 * - Keyboard navigation (Escape, Arrow keys)
 */

class ZigzagGallery {
    constructor(gallerySelector = '#gallery', modalSelector = '#photoModal') {
        this.gallery = document.querySelector(gallerySelector);
        this.modal = document.querySelector(modalSelector);
        this.modalImage = this.modal?.querySelector('img') || null;
        this.currentPhotoIndex = 0;
        
        this.init();
    }
    
    init() {
        if (!this.gallery) return;
        
        // Apply zigzag layout
        this.applyZigzagLayout();
        
        // Event listeners
        this.attachEventListeners();
        
        // Close modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closeModal();
        });
        
        // Navigation dengan arrow keys
        document.addEventListener('keydown', (e) => {
            if (!this.modal || this.modal.style.display !== 'block') return;
            
            if (e.key === 'ArrowLeft') this.previousPhoto();
            if (e.key === 'ArrowRight') this.nextPhoto();
        });
    }
    
    /**
     * Apply zigzag layout CSS
     */
    applyZigzagLayout() {
        const style = document.createElement('style');
        style.textContent = `
            .zigzag-gallery {
                display: flex;
                flex-direction: column;
                gap: 30px;
                margin: 40px auto;
                max-width: 900px;
                padding: 0 20px;
            }
            
            .zigzag-gallery .photo-item {
                display: flex;
                align-items: center;
                margin: 20px 0;
            }
            
            .zigzag-gallery .photo-item:nth-child(odd) {
                justify-content: flex-start;
            }
            
            .zigzag-gallery .photo-item:nth-child(even) {
                justify-content: flex-end;
            }
            
            .zigzag-gallery img {
                max-width: 350px;
                width: 100%;
                height: auto;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
                cursor: pointer;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                animation: fadeInGallery 0.6s ease-out;
            }
            
            .zigzag-gallery img:hover {
                transform: scale(1.05);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            }
            
            @keyframes fadeInGallery {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            /* Modal styles */
            .modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.8);
                animation: fadeInModal 0.3s ease;
                overflow: auto;
            }
            
            @keyframes fadeInModal {
                from {
                    opacity: 0;
                }
                to {
                    opacity: 1;
                }
            }
            
            .modal-content {
                position: relative;
                display: flex;
                justify-content: center;
                align-items: center;
                width: 100%;
                height: 100%;
                padding: 40px 20px;
            }
            
            .modal img {
                max-width: 90vw;
                max-height: 85vh;
                object-fit: contain;
                border-radius: 8px;
                animation: zoomInImage 0.4s ease;
            }
            
            @keyframes zoomInImage {
                from {
                    transform: scale(0.9);
                    opacity: 0;
                }
                to {
                    transform: scale(1);
                    opacity: 1;
                }
            }
            
            .modal-close {
                position: absolute;
                right: 30px;
                top: 20px;
                color: white;
                font-size: 40px;
                cursor: pointer;
                transition: transform 0.2s;
                z-index: 1001;
            }
            
            .modal-close:hover {
                transform: scale(1.2);
            }
            
            .modal-nav {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                color: white;
                font-size: 40px;
                cursor: pointer;
                padding: 20px;
                user-select: none;
                z-index: 1001;
            }
            
            .modal-nav:hover {
                color: #ddd;
            }
            
            .modal-nav.prev {
                left: 20px;
            }
            
            .modal-nav.next {
                right: 20px;
            }
            
            .modal-info {
                position: absolute;
                bottom: 20px;
                left: 20px;
                color: white;
                font-size: 14px;
                background: rgba(0, 0, 0, 0.5);
                padding: 10px 15px;
                border-radius: 5px;
            }
            
            /* Responsive mobile */
            @media (max-width: 600px) {
                .zigzag-gallery {
                    gap: 20px;
                    padding: 0 10px;
                }
                
                .zigzag-gallery img {
                    max-width: 100%;
                }
                
                .modal-close {
                    right: 15px;
                    top: 10px;
                    font-size: 30px;
                }
                
                .modal-nav {
                    font-size: 30px;
                    padding: 10px;
                }
                
                .modal-nav.prev {
                    left: 10px;
                }
                
                .modal-nav.next {
                    right: 10px;
                }
            }
        `;
        
        document.head.appendChild(style);
    }
    
    /**
     * Attach event listeners ke gallery images
     */
    attachEventListeners() {
        const images = this.gallery.querySelectorAll('img');
        
        images.forEach((img, index) => {
            img.addEventListener('click', () => this.openModal(img, index));
        });
    }
    
    /**
     * Open modal dengan foto tertentu
     */
    openModal(imgElement, index) {
        if (!this.modal) return;
        
        this.currentPhotoIndex = index;
        this.modalImage.src = imgElement.src;
        this.modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        this.updateModalNav();
    }
    
    /**
     * Close modal
     */
    closeModal() {
        if (!this.modal) return;
        
        this.modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    /**
     * Next photo
     */
    nextPhoto() {
        const images = this.gallery.querySelectorAll('img');
        this.currentPhotoIndex = (this.currentPhotoIndex + 1) % images.length;
        this.modalImage.src = images[this.currentPhotoIndex].src;
        this.updateModalNav();
    }
    
    /**
     * Previous photo
     */
    previousPhoto() {
        const images = this.gallery.querySelectorAll('img');
        this.currentPhotoIndex = (this.currentPhotoIndex - 1 + images.length) % images.length;
        this.modalImage.src = images[this.currentPhotoIndex].src;
        this.updateModalNav();
    }
    
    /**
     * Update modal navigation buttons
     */
    updateModalNav() {
        const totalPhotos = this.gallery.querySelectorAll('img').length;
        const infoEl = this.modal?.querySelector('.modal-info');
        
        if (infoEl) {
            infoEl.textContent = `${this.currentPhotoIndex + 1} / ${totalPhotos}`;
        }
    }
}

/**
 * Initialize gallery when DOM is ready
 */
document.addEventListener('DOMContentLoaded', () => {
    const gallery = new ZigzagGallery();
});

/**
 * Helper functions (backward compatible)
 */
function openPhotoModal(imgElement) {
    const modal = document.getElementById('photoModal');
    if (modal) {
        modal.style.display = 'block';
        const modalImg = modal.querySelector('img');
        if (modalImg) {
            modalImg.src = imgElement.src;
        }
        document.body.style.overflow = 'hidden';
    }
}

function closeModal() {
    const modal = document.getElementById('photoModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Create modal HTML if not exists
 */
document.addEventListener('DOMContentLoaded', () => {
    if (!document.getElementById('photoModal')) {
        const modalHTML = `
            <div id="photoModal" class="modal" onclick="if(event.target === this) closeModal()">
                <span class="modal-close" onclick="closeModal()">&times;</span>
                <span class="modal-nav prev" onclick="prevPhoto()">&#10094;</span>
                <div class="modal-content">
                    <img id="modalImage" src="" alt="Photo">
                </div>
                <span class="modal-nav next" onclick="nextPhoto()">&#10095;</span>
                <div class="modal-info">1 / 1</div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
});

// Helper untuk navigation
function nextPhoto() {
    console.log('Next photo');
}

function prevPhoto() {
    console.log('Previous photo');
}
