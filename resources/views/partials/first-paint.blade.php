{{-- Puts the theme and the state of both sidebars on <html> before anything is
     painted. The server cannot know the device's mode or what this browser
     remembers. It must be the same on every page, so that it runs only once. --}}
<script>
    (() => {
        const root = document.documentElement;
        const darkDevice = matchMedia('(prefers-color-scheme: dark)');
        const narrow = matchMedia('(width < 80rem)');
        const chosen = {};

        // Below 1280px the right sidebar starts minimized, whatever it is above that.
        const key = (side) => `projectile.${side}${side === 'right' && narrow.matches ? '.narrow' : ''}`;

        const remembered = (side) => {
            try {
                return localStorage.getItem(key(side));
            } catch {
                return null;
            }
        };

        window.shell = {
            narrow,

            paint() {
                Object.assign(root.dataset, chosen);
                root.dataset.left = remembered('left') ?? 'open';
                root.dataset.right = remembered('right') ?? (narrow.matches ? 'minimized' : 'open');
                root.classList.toggle('dark', root.dataset.mode === 'dark' || (root.dataset.mode === 'system' && darkDevice.matches));
            },

            setTheme(color, mode) {
                Object.assign(chosen, { color, mode });
                this.paint();
            },

            setSidebar(side, state) {
                root.dataset[side] = state;

                try {
                    localStorage.setItem(key(side), state);
                } catch {
                    // Without storage the choice lasts until the next page.
                }
            },
        };

        shell.paint();
        darkDevice.addEventListener('change', () => shell.paint());
        narrow.addEventListener('change', () => shell.paint());
        document.addEventListener('livewire:navigating', (event) => event.detail.onSwap(() => shell.paint()));
    })();
</script>
