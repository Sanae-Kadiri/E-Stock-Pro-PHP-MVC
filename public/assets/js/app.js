// Confort uniquement (aucune sécurité ici : elle est dans le PHP).
// Demande une confirmation avant d'envoyer un formulaire portant l'attribut data-confirm.
document.addEventListener('submit', function (e) {
    var message = e.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        e.preventDefault();
    }
});