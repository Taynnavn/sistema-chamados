-- Sistema seguro de chamados: criação do banco e das tabelas.
-- Rode no MySQL (phpMyAdmin > Importar, ou Workbench). Recria as tabelas do zero.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS chamados DEFAULT CHARACTER SET utf8mb4;
USE chamados;

DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS login_tentativas;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS users;

-- Usuários. O perfil só aceita dois valores e, por padrão, é 'funcionario'.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(100) NOT NULL,
  email         VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  perfil        ENUM('funcionario','admin') NOT NULL DEFAULT 'funcionario',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_email UNIQUE (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Chamados. Um usuário tem vários chamados (1:N).
CREATE TABLE tickets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  titulo     VARCHAR(150) NOT NULL,
  descricao  TEXT NOT NULL,
  categoria  ENUM('hardware','software','rede','outros') NOT NULL,
  prioridade ENUM('baixa','media','alta') NOT NULL DEFAULT 'media',
  status     ENUM('pendente','em_atendimento','resolvido') NOT NULL DEFAULT 'pendente',
  resposta   TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tickets_user (user_id),
  INDEX idx_tickets_status (status),
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Tentativas de login com erro (bloqueio temporário, desafio adicional).
CREATE TABLE login_tentativas (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(254) NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentativas_email (email, criado_em)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Registro de auditoria: quem fez o quê e quando. Nunca guarda senha.
-- user_id não tem chave estrangeira de propósito: o registro continua mesmo se o usuário sumir,
-- e também registra ações de quem não está logado (ex.: tentativa de login).
CREATE TABLE auditoria (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NULL,
  acao      VARCHAR(40)  NOT NULL,
  detalhe   VARCHAR(255) NOT NULL DEFAULT '',
  ip        VARCHAR(45)  NOT NULL DEFAULT '',
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_auditoria_data (criado_em)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
