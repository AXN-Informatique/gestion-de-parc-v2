// Variable globale pour suivre l'état d'affichage
var isVisible = false;

/**
 * Toggle the visibility of all password and textarea fields with data-hide attribute.
 */
function toggleAllFields(display) {
    if (display === true) {
        isVisible = display;
    } else {
        isVisible = !isVisible;  // Inverse l'état de visibilité
    }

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

                field.disabled = false;

            } else {
                // Masquer le texte avec des astérisques
                if (!field.getAttribute('data-orig-value')) {
                    field.setAttribute('data-orig-value', field.value);
                    field.disabled = true;
                }
                field.value = "*".repeat(field.value.length);
            }
        }
    });

    // Mettre à jour le texte du bouton
    document.getElementById('toggleButton').innerHTML =
        `<img src="img/shield-alt-solid.svg" alt="Accueil" border="0" width="12px"> ` +
        (isVisible ? "Masquer les données masquées" : "Afficher les données masquées");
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
        textarea.disabled = true;
    });
}

// Appeler la fonction d'initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('toggleButton')) {
        initializeTextareas();
        // Attacher l'événement de clic au bouton
        document.getElementById('toggleButton').addEventListener('click', toggleAllFields);


        var validerButton = document.getElementsByName('valider')[0] ||
            document.getElementsByName('submit')[0] ||
            document.getElementsByName('Enregistrer')[0];

        validerButton.addEventListener('click', function() {
            toggleAllFields(true);
        });
    }
});