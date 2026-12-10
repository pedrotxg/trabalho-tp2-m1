-- Biblioteca Escolar - script de criação do banco de dados
-- Basta executar este arquivo no MySQL/MariaDB (ex.: phpMyAdmin > Importar).
-- Usuário inicial do sistema: login "admin", senha "admin123".

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS biblioteca_tp2;
CREATE DATABASE biblioteca_tp2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biblioteca_tp2;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    login VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE leitores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    nascimento DATE NOT NULL,
    tipo ENUM('aluno', 'professor', 'funcionario') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    isbn VARCHAR(13) NOT NULL UNIQUE,
    autor VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL,
    editora VARCHAR(100) NOT NULL,
    ano_publicacao INT NOT NULL,
    total INT NOT NULL,
    disponiveis INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE emprestimos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_leitor INT NOT NULL,
    id_livro INT NOT NULL,
    data DATE NOT NULL,
    prevista DATE NOT NULL,
    devolucao DATE NULL,
    estado_livro ENUM('bom', 'danificado', 'perdido') NULL,
    status ENUM('ativo', 'devolvido') NOT NULL DEFAULT 'ativo',
    observacoes TEXT NULL,
    FOREIGN KEY (id_leitor) REFERENCES leitores (id),
    FOREIGN KEY (id_livro) REFERENCES livros (id)
) ENGINE=InnoDB;

CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_leitor INT NOT NULL,
    id_livro INT NOT NULL,
    data DATE NOT NULL,
    prioridade ENUM('normal', 'alta') NOT NULL DEFAULT 'normal',
    status ENUM('ativa', 'atendida', 'cancelada') NOT NULL DEFAULT 'ativa',
    observacoes TEXT NULL,
    FOREIGN KEY (id_leitor) REFERENCES leitores (id),
    FOREIGN KEY (id_livro) REFERENCES livros (id)
) ENGINE=InnoDB;

CREATE TABLE multas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_emprestimo INT NOT NULL,
    dias_atraso INT NOT NULL,
    valor DECIMAL(8, 2) NOT NULL,
    forma_pagamento ENUM('dinheiro', 'pix', 'cartao', 'a_pagar_depois') NULL,
    status ENUM('pendente', 'paga') NOT NULL DEFAULT 'pendente',
    FOREIGN KEY (id_emprestimo) REFERENCES emprestimos (id)
) ENGINE=InnoDB;

-- Dados iniciais

INSERT INTO usuarios (nome, login, senha) VALUES
('Administrador', 'admin', '$2y$10$34zuRjoBNVTUOR9dukBEy.7K1SonFZVhAxrtUALzU5TVnlZIEq1IW');

INSERT INTO leitores (id, nome, cpf, email, telefone, nascimento, tipo) VALUES
(1, 'Pedro Teixeira', '11122233344', 'pedroteixeira@escola.com', '34999990001', '2010-05-10', 'aluno'),
(2, 'Rafaela Nogueira', '22233344455', 'rafaelanogueira@escola.com', '34999990002', '2008-03-02', 'aluno'),
(3, 'Sarah Gontijo', '33344455566', 'sarahgontijo@escola.com', '34999990003', '1985-11-20', 'professor');

INSERT INTO livros (id, titulo, isbn, autor, categoria, editora, ano_publicacao, total, disponiveis) VALUES
(1, 'Dom Casmurro', '9788501000011', 'Machado de Assis', 'Romance', 'Garnier', 1899, 3, 2),
(2, 'O Pequeno Príncipe', '9788501000028', 'Antoine de Saint-Exupéry', 'Infantojuvenil', 'Agir', 1943, 2, 1),
(3, 'Capitães da Areia', '9788501000035', 'Jorge Amado', 'Romance', 'José Olympio', 1937, 1, 0),
(4, 'Vidas Secas', '9788501000042', 'Graciliano Ramos', 'Romance', 'José Olympio', 1938, 2, 1);

INSERT INTO emprestimos (id, id_leitor, id_livro, data, prevista, devolucao, estado_livro, status) VALUES
(1, 2, 1, '2026-10-01', '2026-10-15', NULL, NULL, 'ativo'),
(2, 2, 2, '2026-10-01', '2026-10-15', NULL, NULL, 'ativo'),
(3, 2, 3, '2026-10-01', '2026-10-15', NULL, NULL, 'ativo'),
(4, 3, 4, '2026-08-01', '2026-08-15', '2026-08-22', 'bom', 'devolvido'),
(5, 1, 4, '2026-09-01', '2026-09-15', NULL, NULL, 'ativo');

INSERT INTO reservas (id, id_leitor, id_livro, data, prioridade, status) VALUES
(1, 2, 3, '2026-10-02', 'normal', 'ativa');

INSERT INTO multas (id, id_emprestimo, dias_atraso, valor, forma_pagamento, status) VALUES
(1, 4, 7, 3.50, 'a_pagar_depois', 'pendente');
