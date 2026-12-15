<button type="button" class="btn btn-white btn-sm !px-3" aria-label="Toggle dark mode"
        x-data="{ d: document.documentElement.dataset.theme === 'dark' }"
        @click="d = !d; setTheme(d ? 'dark' : 'light')"><span x-text="d ? '☀️' : '🌙'">🌙</span></button>
