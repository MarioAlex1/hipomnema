import '../../public/js/theme.js';
import { createIcons, icons } from 'lucide';

// O pacote local exige o catálogo de ícones para transformar data-lucide em SVG.
window.lucide = {
    createIcons: () => createIcons({ icons }),
};

window.lucide.createIcons();
