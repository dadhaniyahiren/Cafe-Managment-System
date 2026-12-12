/**
 * Cafe Management System - Core JavaScript Handler
 */

document.addEventListener("DOMContentLoaded", function () {
    // Loader progress animation and hide
    const loader = document.getElementById("loader-wrapper");
    if (loader) {
        const progressText = loader.querySelector(".loader-progress-text");
        const progressBar = loader.querySelector(".loader-progress-bar");
        
        let startTimestamp = null;
        const duration = 2500; // 2.5 seconds count animation
        
        const animate = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const currentVal = Math.floor(progress * 100);
            
            if (progressText) progressText.textContent = currentVal;
            if (progressBar) progressBar.style.width = `${currentVal}%`;
            
            if (progress < 1) {
                window.requestAnimationFrame(animate);
            } else {
                // Wait 500ms after reaching 100%, then fade out
                setTimeout(() => {
                    loader.style.opacity = "0";
                    setTimeout(() => loader.style.display = "none", 500);
                }, 500);
            }
        };
        window.requestAnimationFrame(animate);
    }

    // Toggle Sidebar
    const sidebarCollapse = document.getElementById("sidebarCollapse");
    const sidebar = document.getElementById("sidebar");
    if (sidebarCollapse && sidebar) {
        sidebarCollapse.addEventListener("click", function () {
            sidebar.classList.toggle("active");
        });
    }

    // Dark Mode Toggle Logic
    const themeToggleBtn = document.getElementById("theme-toggle");
    if (!localStorage.getItem("theme")) {
        localStorage.setItem("theme", "dark");
    }
    const currentTheme = localStorage.getItem("theme") || "dark";

    // Set initial theme
    document.documentElement.setAttribute("data-theme", currentTheme);
    updateThemeIcon(currentTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener("click", function () {
            let theme = document.documentElement.getAttribute("data-theme");
            let targetTheme = "light";

            if (theme === "light") {
                targetTheme = "dark";
            }

            document.documentElement.setAttribute("data-theme", targetTheme);
            localStorage.setItem("theme", targetTheme);
            updateThemeIcon(targetTheme);
        });
    }

    function updateThemeIcon(theme) {
        const icon = document.querySelector("#theme-toggle i");
        if (icon) {
            if (theme === "dark") {
                icon.className = "fas fa-sun";
            } else {
                icon.className = "fas fa-moon";
            }
        }
    }

    // Auto-dismiss Alerts after 5 seconds
    const alerts = document.querySelectorAll(".alert-dismissible");
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });
});

/**
 * Show global loading spinner
 */
function showSpinner() {
    const loader = document.getElementById("loader-wrapper");
    if (loader) {
        loader.style.display = "flex";
        loader.style.opacity = "1";
    }
}

/**
 * Hide global loading spinner
 */
function hideSpinner() {
    const loader = document.getElementById("loader-wrapper");
    if (loader) {
        loader.style.opacity = "0";
        setTimeout(() => loader.style.display = "none", 500);
    }
}

/**
 * Send secure requests with CSRF headers helper
 */
function getCsrfToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}
