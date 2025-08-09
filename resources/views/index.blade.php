<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Disparador de Mensagens em Massa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link rel="icon" href="https://static.whatsapp.net/rsrc.php/v3/yP/r/rYZqPCBaG70.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fab fa-whatsapp me-2"></i> Disparador de Mensagens via WhatsApp</h3>
                    </div>
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <form id="messageForm">
                            @csrf
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <div class="mb-4">
                                <label for="numbers" class="form-label">
                                    <i class="fas fa-mobile-alt me-2"></i> Números (separados por vírgula)
                                </label>
                                <textarea class="form-control" id="numbers" name="numbers" rows="3" 
                                          placeholder="Ex: 5511999999999, 5511888888888" required></textarea>
                            </div>
                            <div class="mb-4">
                                <label for="message" class="form-label">
                                    <i class="fas fa-comment-dots me-2"></i> Mensagem
                                </label>
                                <textarea class="form-control" id="message" name="message" rows="5" 
                                          placeholder="Digite sua mensagem aqui..." required></textarea>
                            </div>
                            
                            <div class="loading" id="loading">
                                <div class="loading-spinner"></div>
                                <p class="mt-2">Enviando mensagens...</p>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-paper-plane me-2"></i> Enviar Mensagens
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Font Awesome para ícones -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
  document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('messageForm');
    const loading = document.getElementById('loading');
    const submitBtn = document.getElementById('submitBtn');
    
    loading.style.display = 'none'; // Garante que está escondido inicialmente

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Validação
        const numbers = form.numbers.value.trim();
        const message = form.message.value.trim();
        
        if (!numbers) {
            showAlert('Insira pelo menos um número', 'danger');
            return;
        }
        
        if (!message) {
            showAlert('A mensagem não pode estar vazia', 'danger');
            return;
        }
        
        // Mostra loading
        loading.style.display = 'block';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('/send-messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    numbers: numbers,
                    message: message
                })
            });
            
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || 'Erro no envio');
            }
            
            if (data.success) {
                showResults(data);
                form.reset();
            }
        } catch (error) {
            console.error('Erro:', error);
            showAlert(`Falha: ${error.message}`, 'danger');
        } finally {
            loading.style.display = 'none';
            submitBtn.disabled = false;
        }
    });

    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Remove alertas anteriores
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());
        
        form.prepend(alertDiv);
    }

    function showResults(data) {
        let alertType = data.stats.failed > 0 ? 'warning' : 'success';
        let alertMessage = `
            <strong>${data.stats.success} mensagens enviadas com sucesso</strong>
            ${data.stats.failed > 0 ? ` (${data.stats.failed} falhas)` : ''}
        `;
        
        showAlert(alertMessage, alertType);
        
        // Mostrar detalhes em uma tabela (opcional)
        const detailsDiv = document.createElement('div');
        detailsDiv.className = 'mt-4';
        detailsDiv.innerHTML = `
            <h5>Detalhes dos Envios</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Status</th>
                            <th>Detalhes</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.results.map(result => `
                            <tr class="${result.status === 'success' ? 'table-success' : 'table-danger'}">
                                <td>${result.number}</td>
                                <td>${result.status === 'success' ? 'Sucesso' : 'Falha'}</td>
                                <td>${result.status === 'success' ? result.sid : result.error}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
        
        // Remove detalhes anteriores
        const existingDetails = document.querySelector('#detailsResults');
        if (existingDetails) existingDetails.remove();
        
        detailsDiv.id = 'detailsResults';
        form.appendChild(detailsDiv);
    }
});
    </script>
</body>
</html>