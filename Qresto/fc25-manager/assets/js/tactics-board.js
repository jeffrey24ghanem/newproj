/**
 * War Room Tactics Board
 * Handles interactive pitch logic, player dragging, and formation saving.
 */

class TacticsBoard {
    constructor(canvasId, containerId) {
        this.canvas = document.getElementById(canvasId);
        this.ctx = this.canvas.getContext('2d');
        this.container = document.getElementById(containerId);

        // Configuration
        this.width = 0;
        this.height = 0;
        this.players = []; // Array of player objects {id, name, number, x, y, isDragging}
        this.dragIndex = -1;
        this.isDragging = false;

        // Pitch Colors
        this.colors = {
            grass: '#10b981',
            grassDark: '#059669',
            line: 'rgba(255, 255, 255, 0.8)',
            text: '#ffffff'
        };

        this.init();
    }

    init() {
        // Handle Resize
        this.resize();
        window.addEventListener('resize', () => this.resize());

        // Event Listeners
        this.canvas.addEventListener('mousedown', (e) => this.handleMouseDown(e));
        this.canvas.addEventListener('mousemove', (e) => this.handleMouseMove(e));
        this.canvas.addEventListener('mouseup', (e) => this.handleMouseUp(e));

        // Touch Support
        this.canvas.addEventListener('touchstart', (e) => this.handleTouchStart(e));
        this.canvas.addEventListener('touchmove', (e) => this.handleTouchMove(e));
        this.canvas.addEventListener('touchend', (e) => this.handleMouseUp(e));

        // Start Loop
        this.animate();
    }

    resize() {
        const rect = this.container.getBoundingClientRect();
        this.width = rect.width;
        this.height = rect.height; // Keep aspect ratio logic in CSS or parent

        // Fix for high DPI screens
        const dpr = window.devicePixelRatio || 1;
        this.canvas.width = this.width * dpr;
        this.canvas.height = this.height * dpr;
        this.ctx.scale(dpr, dpr);

        this.draw();
    }

    addPlayer(player) {
        // Normalize position if 0-100% -> pixels
        // If x/y are missing, place in default spots
        const x = player.tactic_x ? (player.tactic_x / 100) * this.width : this.width * 0.5;
        const y = player.tactic_y ? (player.tactic_y / 100) * this.height : this.height * 0.5;

        this.players.push({
            ...player,
            x: x,
            y: y,
            targetX: x,
            targetY: y
        });
    }

    clearPlayers() {
        this.players = [];
    }

    // --- Interaction Handlers ---

    getPos(e) {
        const rect = this.canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: clientX - rect.left,
            y: clientY - rect.top
        };
    }

    handleMouseDown(e) {
        e.preventDefault();
        const pos = this.getPos(e);

        // Check collision (reverse order to pick top element)
        for (let i = this.players.length - 1; i >= 0; i--) {
            const p = this.players[i];
            const dx = pos.x - p.x;
            const dy = pos.y - p.y;
            // Radius check (approx 20px)
            if (dx * dx + dy * dy < 400) {
                this.dragIndex = i;
                this.isDragging = true;
                return;
            }
        }
    }

    handleTouchStart(e) {
        this.handleMouseDown(e);
    }

    handleMouseMove(e) {
        if (!this.isDragging) return;
        e.preventDefault();

        const pos = this.getPos(e);
        const p = this.players[this.dragIndex];

        // Boundary checks
        p.x = Math.max(10, Math.min(this.width - 10, pos.x));
        p.y = Math.max(10, Math.min(this.height - 10, pos.y));
    }

    handleTouchMove(e) {
        this.handleMouseMove(e);
    }

    handleMouseUp(e) {
        if (this.isDragging) {
            this.isDragging = false;
            this.dragIndex = -1;
            // Trigger save callback here if needed
            if (this.onFormationChange) {
                this.onFormationChange(this.exportFormation());
            }
        }
    }

    // --- Drawing ---

    drawPitch() {
        const w = this.width;
        const h = this.height;

        // Grass
        // this.ctx.fillStyle = this.colors.grass; // Use CSS background for complex texture
        // this.ctx.fillRect(0, 0, w, h);

        // Lines
        this.ctx.strokeStyle = this.colors.line;
        this.ctx.lineWidth = 2;
        this.ctx.beginPath();

        // Outer info
        this.ctx.strokeRect(10, 10, w - 20, h - 20);

        // Halfway line
        this.ctx.moveTo(10, h / 2);
        this.ctx.lineTo(w - 10, h / 2);

        // Center Circle
        this.ctx.moveTo(w / 2 + 50, h / 2);
        this.ctx.arc(w / 2, h / 2, 50, 0, Math.PI * 2);

        // Penalty Areas
        // Top
        this.ctx.strokeRect(w / 2 - 100, 10, 200, 100);
        // Bottom
        this.ctx.strokeRect(w / 2 - 100, h - 110, 200, 100);

        this.ctx.stroke();
    }

    drawPlayer(p) {
        const r = 16;

        // Shadow
        this.ctx.fillStyle = 'rgba(0,0,0,0.3)';
        this.ctx.beginPath();
        this.ctx.arc(p.x + 2, p.y + 4, r, 0, Math.PI * 2);
        this.ctx.fill();

        // Circle
        this.ctx.fillStyle = this.colors.text; // White bg
        this.ctx.beginPath();
        this.ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
        this.ctx.fill();

        // Border
        this.ctx.strokeStyle = '#7c3aed'; // Primary Color
        this.ctx.lineWidth = 3;
        this.ctx.stroke();

        // Number
        this.ctx.fillStyle = '#0f172a';
        this.ctx.font = 'bold 12px Inter';
        this.ctx.textAlign = 'center';
        this.ctx.textBaseline = 'middle';
        this.ctx.fillText(p.number || '?', p.x, p.y);

        // Name Tag
        this.ctx.fillStyle = 'rgba(15, 23, 42, 0.8)';
        this.ctx.beginPath();
        this.ctx.roundRect(p.x - 40, p.y + 20, 80, 20, 4);
        this.ctx.fill();

        this.ctx.fillStyle = '#fff';
        this.ctx.font = '10px Inter';
        this.ctx.fillText(p.name, p.x, p.y + 30);
    }

    draw() {
        this.ctx.clearRect(0, 0, this.width, this.height);

        this.drawPitch();

        this.players.forEach(p => this.drawPlayer(p));
    }

    animate() {
        this.draw();
        requestAnimationFrame(() => this.animate());
    }

    exportFormation() {
        // Return positions as percentages (0-100)
        return this.players.map(p => ({
            id: p.id,
            x: Math.round((p.x / this.width) * 100),
            y: Math.round((p.y / this.height) * 100)
        }));
    }
}
