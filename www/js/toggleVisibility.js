// Variable globale pour suivre l'état d'affichage
var isVisible = false;

/**
 * Toggle the visibility of all password and textarea fields with data-hide attribute.
 */
function toggleAllFields() {
    isVisible = !isVisible;  // Inverse l'état de visibilité

    // Sélectionner tous les champs 'password' et 'textarea' avec l'attribut data-hide
    var fields = document.querySelectorAll('input[type="password"][data-hide], input[type="text"][data-hide], textarea[data-hide]');

    fields.forEach(function(field) {
        if (field.type === "password" || field.type === "text") {
            // Gestion pour les champs de type password ou text
            if (isVisible) {
                // Afficher le contenu
                if (field.type === "password") {
                    field.type = "text";
                }
            } else {
                // Masquer le contenu
                if (field.type === "text") {
                    field.type = "password";
                }
            }
        } else if (field.tagName.toLowerCase() === "textarea") {
            // Gestion pour les champs textarea
            if (isVisible) {
                // Afficher le texte original
                if (field.getAttribute('data-orig-value')) {
                    field.value = field.getAttribute('data-orig-value');
                    field.removeAttribute('data-orig-value');
                }
            } else {
                // Masquer le texte avec des astérisques
                if (!field.getAttribute('data-orig-value')) {
                    field.setAttribute('data-orig-value', field.value);
                }
                field.value = "*".repeat(field.value.length);
            }
        }
    });

    // Mettre à jour le texte du bouton
    document.getElementById('toggleButton').textContent = isVisible ? "Masquer les champs sensibles" : "Afficher les champs masqués";
}

/**
 * Initialize textareas with asterisks if they have a value.
 */
function initializeTextareas() {
    var textareas = document.querySelectorAll('textarea[data-hide]');
    textareas.forEach(function(textarea) {
        if (textarea.value) {
            textarea.setAttribute('data-orig-value', textarea.value);
            textarea.value = "*".repeat(textarea.value.length);
        }
    });
}

// Appeler la fonction d'initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
    initializeTextareas();

    // Attacher l'événement de clic au bouton
    document.getElementById('toggleButton').addEventListener('click', toggleAllFields);
});