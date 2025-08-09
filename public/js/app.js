document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('messageForm');

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(form);

        // Use o nome da rota em vez do caminho fixo
        fetch(route('send.messages'), {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Mensagens enviadas com sucesso!');
                    form.reset();
                } else {
                    alert('Erro ao enviar mensagens: ' + (data.message || 'Tente novamente'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro ao enviar mensagens');
            });
    });
});