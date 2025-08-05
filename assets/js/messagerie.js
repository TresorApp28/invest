document.addEventListener('DOMContentLoaded', function() {
    const contacts = document.querySelectorAll('.contact');
    const messageInput = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-btn');
    const chatMessages = document.getElementById('chat-messages');
    
    // Activer la discussion lorsqu'un contact est sélectionné
    contacts.forEach(contact => {
        contact.addEventListener('click', function() {
            // Retirer la classe active de tous les contacts
            contacts.forEach(c => c.classList.remove('active'));
            // Ajouter la classe active au contact sélectionné
            this.classList.add('active');
            
            // Mettre à jour l'en-tête du chat
            const contactName = this.querySelector('span').textContent;
            document.querySelector('.chat-header h3').textContent = contactName;
            document.querySelector('.chat-header p').textContent = 'En ligne';
            
            // Activer le champ de saisie
            messageInput.disabled = false;
            sendBtn.disabled = false;
            
            // Vider les messages (pour l'exemple)
            chatMessages.innerHTML = '';
            
            // Ajouter un état vide stylisé
            const emptyState = document.createElement('div');
            emptyState.className = 'empty-state';
            emptyState.innerHTML = `
                <p>Aucun message échangé avec ${contactName.split(' ')[0]}</p>
                <p>Envoyez votre premier message !</p>
            `;
            chatMessages.appendChild(emptyState);
        });
    });
    
    // Gérer l'envoi de message
    sendBtn.addEventListener('click', function() {
        const messageText = messageInput.value.trim();
        if (messageText) {
            // Créer un nouveau message
            const messageElement = document.createElement('div');
            messageElement.className = 'message sent';
            messageElement.innerHTML = `
                <p>${messageText}</p>
                <span>${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
            `;
            
            // Supprimer l'état vide s'il existe
            const emptyState = chatMessages.querySelector('.empty-state');
            if (emptyState) {
                chatMessages.removeChild(emptyState);
            }
            
            // Ajouter le message et vider le champ
            chatMessages.appendChild(messageElement);
            messageInput.value = '';
            
            // Faire défiler vers le bas
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    });
    
    // Permettre d'envoyer avec la touche Entrée
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendBtn.click();
        }
    });
});