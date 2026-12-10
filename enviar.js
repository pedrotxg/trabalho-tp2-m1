document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('form');
  const resultado = document.getElementById('resultado');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    resultado.textContent = 'Enviando...';
    try {
      const resp = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form)
      });
      if (resp.status === 401) {
        window.location.href = 'login.html';
        return;
      }
      const dados = await resp.json();
      mostrar(dados);
      if (dados.sucesso) {
        if (dados.redirecionar) {
          window.location.href = dados.redirecionar;
          return;
        }
        form.reset();
        if (typeof window.aposSalvar === 'function') {
          window.aposSalvar();
        }
        if (typeof window.carregarTabelas === 'function') {
          window.carregarTabelas();
        }
      }
    } catch (erro) {
      resultado.textContent = 'Erro de comunicação com o servidor.';
    }
  });

  function mostrar(d) {
    resultado.textContent = '';
    const p = document.createElement('p');
    p.textContent = d.mensagem;
    resultado.appendChild(p);

    if (d.erros && d.erros.length > 0) {
      const ul = document.createElement('ul');
      d.erros.forEach((msg) => {
        const li = document.createElement('li');
        li.textContent = msg;
        ul.appendChild(li);
      });
      resultado.appendChild(ul);
    }
  }
});
