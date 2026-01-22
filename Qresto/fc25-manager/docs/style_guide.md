# Style Guide

The FC25 Manager interface uses a custom "Ultra Premium Glassmorphism Theme" designed for a modern, high-tech aesthetic.

## Color Palette

| Variable | Hex Code | Usage |
| :--- | :--- | :--- |
| `--primary-color` | `#7c3aed` | Branding, Main Highlights (Electric Violet) |
| `--primary-light` | `#a78bfa` | Hovers, Accents |
| `--secondary-color` | `#00ff85` | Success, Positive Trends (Cyber Mint) |
| `--bg-dark` | `#050507` | Main Background |
| `--bg-surface` | `#0a0a0f` | Modal/Card Backgrounds |
| `--accent-color` | `#f43f5e` | Alerts, Notifications (Rose Pulse) |

## UI Components

### Glass Panel
The core container for content, featuring a blur effect and subtle border.
```html
<div class="glass-panel">
    <!-- Content -->
</div>
```

### Buttons
Standard button styles with hover effects and bounce transitions.
```html
<button class="btn btn-primary">Primary Action</button>
<button class="btn btn-secondary">Secondary Action</button>
```

### Badges
Used for status indicators (Win/Loss, Player Form).
```html
<span class="badge badge-win">WIN</span>
<span class="badge badge-loss">LOSS</span>
```

### Animations
-   `.animate-fade-in`: Smooth entry animation for page elements.
-   `.animate-pulse-glow`: Continuous glowing effect for key interaction points.

## Typography
-   **Font Family**: 'Inter', 'Outfit', system-ui.
-   **Headings**: Bold (`800`/`900` weight), uppercase letter-spacing for stylistic headers.

## CSS Variables
Defined in `assets/css/style.css`:
```css
:root {
    --glass-blur: blur(24px);
    --transition-smooth: 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    --shadow-lg: 0 32px 64px -12px rgba(0, 0, 0, 0.8);
}
```
