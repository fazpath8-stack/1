    </main>
    <!-- Footer -->
    <footer>
        <div class="container">
            <p>© 2024 CreativeSaudi. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function toggleLanguage() {
            const currentLang = '<?php echo $lang; ?>';
            const newLang = currentLang === 'ar' ? 'en' : 'ar';
            // Redirect to the current page with the new language parameter
            const url = new URL(window.location.href);
            url.searchParams.set('lang', newLang);
            window.location.href = url.toString();
        }

        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        }

        function updateThemeIcon(theme) {
            const darkIcon = document.getElementById('theme-icon-dark');
            const lightIcon = document.getElementById('theme-icon-light');
            if (darkIcon && lightIcon) {
                if (theme === 'dark') {
                    darkIcon.classList.remove('hidden');
                    lightIcon.classList.add('hidden');
                } else {
                    darkIcon.classList.add('hidden');
                    lightIcon.classList.remove('hidden');
                }
            }
        }

        // Initialize theme and language
        (function() {
            // Theme initialization
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            updateThemeIcon(savedTheme);
            
            // Language initialization (handled by PHP session, but for consistency)
            document.documentElement.lang = '<?php echo $lang; ?>';
            document.documentElement.dir = '<?php echo $dir; ?>';
        })();
    </script>
</body>
</html>
