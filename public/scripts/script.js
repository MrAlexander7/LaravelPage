document.addEventListener('DOMContentLoaded', () => {
    const burgerMenu = document.querySelector('.burger-menu');
    const navbar = document.querySelector('.navbar');

    if (burgerMenu && navbar) {
        burgerMenu.addEventListener('click', () => {
            const isOpen = navbar.classList.toggle('open');
            burgerMenu.setAttribute('aria-expanded', String(isOpen));
            burgerMenu.setAttribute('aria-label', isOpen ? 'Закрити меню' : 'Відкрити меню');
        });
    }
});

// Панель керування стилями
function changeTextColor(color) {
    const mainElement = document.querySelector('.Main');
    if (!mainElement) {
        return;
    }

    mainElement.style.color = color;
    mainElement.style.setProperty('--text-primary', color);
    mainElement.style.setProperty('--text-secondary', color);
}

function changeFontSize() {
    const mainElement = document.querySelector('.Main');
    const fontSizeSelector = document.getElementById('font-size-selector');
    if (!mainElement || !fontSizeSelector) {
        return;
    }

    mainElement.style.fontSize = fontSizeSelector.value;
}

function changeWidth() {
    const mainElement = document.querySelector('.Main');
    const widthSlider = document.getElementById('width-slider');
    if (!mainElement || !widthSlider) {
        return;
    }

    mainElement.style.width = `${widthSlider.value}px`;
}

function toggleBackgroundColor() {
    const mainElement = document.querySelector('.Main');
    if (!mainElement) {
        return;
    }

    mainElement.style.backgroundColor = mainElement.style.backgroundColor === 'lightgray' ? '' : 'lightgray';
}

function applyCustomCSS() {
    const customCSSInput = document.getElementById('custom-css');
    if (!customCSSInput) {
        return;
    }

    let styleElement = document.getElementById('user-custom-style');
    if (!styleElement) {
        styleElement = document.createElement('style');
        styleElement.id = 'user-custom-style';
        document.head.appendChild(styleElement);
    }

    styleElement.textContent = customCSSInput.value;
}
