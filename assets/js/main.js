// Video player controls
class VideoPlayer {
    constructor(videoId) {
        this.video = document.getElementById('video-player');
        this.container = document.querySelector('.video-player');
        this.initControls();
        this.initEvents();
        this.trackViews(videoId);
    }
    
    initControls() {
        // Create custom controls
        this.controls = document.createElement('div');
        this.controls.className = 'video-controls';
        // ... Add play/pause, volume, progress, etc.
    }
    
    initEvents() {
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.target.tagName === 'INPUT') return;
            
            switch(e.key) {
                case ' ':
                    e.preventDefault();
                    this.togglePlay();
                    break;
                case 'f':
                    this.toggleFullscreen();
                    break;
                case 'm':
                    this.toggleMute();
                    break;
            }
        });
    }
    
    togglePlay() {
        if (this.video.paused) {
            this.video.play();
        } else {
            this.video.pause();
        }
    }
    
    toggleFullscreen() {
        if (!document.fullscreenElement) {
            this.container.requestFullscreen();
        } else {
            document.exitFullscreen();
        }
    }
    
    toggleMute() {
        this.video.muted = !this.video.muted;
    }
    
    trackViews(videoId) {
        // Track view after 30 seconds of watching
        let watchTime = 0;
        this.video.addEventListener('timeupdate', () => {
            if (this.video.currentTime > 30 && watchTime === 0) {
                watchTime = this.video.currentTime;
                this.recordView(videoId);
            }
        });
    }
    
    async recordView(videoId) {
        try {
            const response = await fetch(`/api/track-view.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ video_id: videoId })
            });
        } catch (error) {
            console.error('Error tracking view:', error);
        }
    }
}

// Subscription handling
class SubscriptionManager {
    constructor(channelId) {
        this.channelId = channelId;
        this.button = document.querySelector('.subscribe-btn');
        this.subscriberCount = document.querySelector('.subscriber-count');
        this.init();
    }
    
    init() {
        if (this.button) {
            this.button.addEventListener('click', () => this.toggleSubscription());
        }
    }
    
    async toggleSubscription() {
        try {
            const response = await fetch('/api/subscribe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    channel_id: this.channelId,
                    action: this.button.classList.contains('subscribed') ? 'unsubscribe' : 'subscribe'
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.updateUI(data);
            }
        } catch (error) {
            console.error('Subscription error:', error);
        }
    }
    
    updateUI(data) {
        if (data.subscribed) {
            this.button.textContent = 'Subscribed';
            this.button.classList.add('subscribed');
        } else {
            this.button.textContent = 'Subscribe';
            this.button.classList.remove('subscribed');
        }
        
        if (this.subscriberCount) {
            this.subscriberCount.textContent = `${data.subscriber_count} subscribers`;
        }
    }
}

// Video upload handling
class VideoUploader {
    constructor() {
        this.dropZone = document.querySelector('.upload-area');
        this.fileInput = document.querySelector('#video-file');
        this.init();
    }
    
    init() {
        if (!this.dropZone) return;
        
        // Click to upload
        this.dropZone.addEventListener('click', () => this.fileInput.click());
        
        // Drag and drop
        this.dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            this.dropZone.classList.add('drag-over');
        });
        
        this.dropZone.addEventListener('dragleave', () => {
            this.dropZone.classList.remove('drag-over');
        });
        
        this.dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            this.dropZone.classList.remove('drag-over');
            this.handleFiles(e.dataTransfer.files);
        });
        
        this.fileInput.addEventListener('change', (e) => {
            this.handleFiles(e.target.files);
        });
    }
    
    handleFiles(files) {
        if (files.length === 0) return;
        
        const file = files[0];
        
        // Validate file type
        if (!file.type.startsWith('video/')) {
            alert('Please upload a video file');
            return;
        }
        
        // Validate file size
        if (file.size > 500 * 1024 * 1024) {
            alert('File is too large (max 500MB)');
            return;
        }
        
        // Preview
        this.previewFile(file);
        
        // Auto-upload
        this.uploadFile(file);
    }
    
    previewFile(file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.querySelector('.upload-preview');
            if (preview) {
                const video = document.createElement('video');
                video.src = e.target.result;
                video.controls = true;
                video.className = 'preview-video';
                preview.innerHTML = '';
                preview.appendChild(video);
            }
        };
        reader.readAsDataURL(file);
    }
    
    async uploadFile(file) {
        const formData = new FormData();
        formData.append('video', file);
        formData.append('title', document.querySelector('#video-title').value);
        formData.append('description', document.querySelector('#video-description').value);
        
        const progressBar = document.querySelector('.upload-progress');
        progressBar.style.display = 'block';
        
        try {
            const response = await fetch('/api/upload.php', {
                method: 'POST',
                body: formData,
                onProgress: (percent) => {
                    progressBar.querySelector('.progress-bar').style.width = percent + '%';
                    progressBar.querySelector('.progress-text').textContent = percent + '%';
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.location.href = `/video.php?id=${data.video_id}`;
            } else {
                alert(data.error || 'Upload failed');
            }
        } catch (error) {
            alert('Upload error: ' + error.message);
        }
    }
}

// Infinite scroll for videos
class InfiniteScroll {
    constructor() {
        this.page = 1;
        this.loading = false;
        this.hasMore = true;
        this.container = document.querySelector('.video-grid');
        this.init();
    }
    
    init() {
        window.addEventListener('scroll', () => {
            if (this.loading || !this.hasMore) return;
            
            const scrollPosition = window.innerHeight + window.scrollY;
            const threshold = document.body.offsetHeight - 500;
            
            if (scrollPosition >= threshold) {
                this.loadMoreVideos();
            }
        });
    }
    
    async loadMoreVideos() {
        this.loading = true;
        this.page++;
        
        try {
            const response = await fetch(`/api/videos.php?page=${this.page}`);
            const data = await response.json();
            
            if (data.videos.length === 0) {
                this.hasMore = false;
                return;
            }
            
            this.renderVideos(data.videos);
        } catch (error) {
            console.error('Error loading videos:', error);
        } finally {
            this.loading = false;
        }
    }
    
    renderVideos(videos) {
        videos.forEach(video => {
            const card = this.createVideoCard(video);
            this.container.appendChild(card);
        });
    }
    
    createVideoCard(video) {
        const card = document.createElement('div');
        card.className = 'video-card fade-in';
        card.innerHTML = `
            <div class="video-thumbnail">
                <img src="${video.thumbnail || '/assets/images/placeholder.jpg'}" alt="${video.title}">
                <span class="video-duration">${video.duration || '00:00'}</span>
            </div>
            <div class="video-info">
                <h3 class="video-title">${video.title}</h3>
                <p class="channel-name">${video.channel_name}</p>
                <p class="video-stats">${video.views} views • ${this.timeAgo(video.created_at)}</p>
            </div>
        `;
        
        card.addEventListener('click', () => {
            window.location.href = `/video.php?id=${video.id}`;
        });
        
        return card;
    }
    
    timeAgo(date) {
        const now = new Date();
        const past = new Date(date);
        const diff = Math.floor((now - past) / 1000);
        
        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
        return Math.floor(diff / 604800) + 'w ago';
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Initialize video player if on video page
    const videoElement = document.getElementById('video-player');
    if (videoElement) {
        const videoId = videoElement.dataset.videoId;
        new VideoPlayer(videoId);
    }
    
    // Initialize subscription if on channel/video page
    const channelId = document.querySelector('.channel-id');
    if (channelId) {
        new SubscriptionManager(channelId.dataset.channelId);
    }
    
    // Initialize uploader if on upload page
    if (document.querySelector('.upload-area')) {
        new VideoUploader();
    }
    
    // Initialize infinite scroll if on home page
    if (document.querySelector('.video-grid')) {
        new InfiniteScroll();
    }
});