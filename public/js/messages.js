// Messagerie : la conversation s'ouvre sur le dernier message.
document.addEventListener('DOMContentLoaded', function () {
    var fil = document.getElementById('fil-messages');
    if (fil) {
        fil.scrollTop = fil.scrollHeight;
    }
});
