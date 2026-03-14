-- ============================================================
-- SISTEMA DE CURRÍCULOS - PERITOS JUDICIAIS
-- Schema MySQL com segurança avançada
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `peritos_judiciais`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `peritos_judiciais`;

-- ============================================================
-- Tabela: usuarios
-- ============================================================
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id`                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `nome`              VARCHAR(120)     NOT NULL,
  `email`             VARCHAR(180)     NOT NULL,
  `senha_hash`        VARCHAR(255)     NOT NULL,
  `perfil`            ENUM('perito','admin') NOT NULL DEFAULT 'perito',
  `ativo`             TINYINT(1)       NOT NULL DEFAULT 0,
  `token_ativacao`    VARCHAR(64)      DEFAULT NULL,
  `token_reset`       VARCHAR(64)      DEFAULT NULL,
  `token_reset_exp`   DATETIME         DEFAULT NULL,
  `tentativas_login`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `bloqueado_ate`     DATETIME         DEFAULT NULL,
  `ultimo_login`      DATETIME         DEFAULT NULL,
  `ip_ultimo_login`   VARCHAR(45)      DEFAULT NULL,
  `criado_em`         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_token_ativacao` (`token_ativacao`),
  KEY `idx_token_reset` (`token_reset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: curriculos
-- ============================================================
CREATE TABLE IF NOT EXISTS `curriculos` (
  `id`                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `usuario_id`        INT UNSIGNED     NOT NULL,
  `foto`              VARCHAR(255)     DEFAULT NULL,
  `cpf`               VARCHAR(14)      DEFAULT NULL COMMENT 'Armazenado criptografado',
  `rg`                VARCHAR(20)      DEFAULT NULL,
  `data_nascimento`   DATE             DEFAULT NULL,
  `telefone`          VARCHAR(20)      DEFAULT NULL,
  `celular`           VARCHAR(20)      DEFAULT NULL,
  `endereco`          VARCHAR(255)     DEFAULT NULL,
  `cidade`            VARCHAR(100)     DEFAULT NULL,
  `estado`            CHAR(2)          DEFAULT NULL,
  `cep`               VARCHAR(10)      DEFAULT NULL,
  `site`              VARCHAR(255)     DEFAULT NULL,
  `linkedin`          VARCHAR(255)     DEFAULT NULL,
  `resumo`            TEXT             DEFAULT NULL,
  `registro_profissional` VARCHAR(50)  DEFAULT NULL,
  `orgao_classe`      VARCHAR(100)     DEFAULT NULL,
  `visibilidade`      ENUM('publico','privado') NOT NULL DEFAULT 'privado',
  `slug`              VARCHAR(100)     DEFAULT NULL,
  `criado_em`         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuario` (`usuario_id`),
  UNIQUE KEY `uq_slug` (`slug`),
  CONSTRAINT `fk_curriculo_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: areas_atuacao
-- ============================================================
CREATE TABLE IF NOT EXISTS `areas_atuacao` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`        VARCHAR(150) NOT NULL,
  `descricao`   VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: curriculo_areas (N:N)
-- ============================================================
CREATE TABLE IF NOT EXISTS `curriculo_areas` (
  `curriculo_id` INT UNSIGNED NOT NULL,
  `area_id`      INT UNSIGNED NOT NULL,
  PRIMARY KEY (`curriculo_id`, `area_id`),
  CONSTRAINT `fk_ca_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ca_area`      FOREIGN KEY (`area_id`)      REFERENCES `areas_atuacao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: formacoes
-- ============================================================
CREATE TABLE IF NOT EXISTS `formacoes` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `tipo`            ENUM('graduacao','especializacao','mestrado','doutorado','pos_doutorado','curso','outro') NOT NULL,
  `titulo`          VARCHAR(200) NOT NULL,
  `instituicao`     VARCHAR(200) NOT NULL,
  `area`            VARCHAR(150) DEFAULT NULL,
  `ano_inicio`      YEAR         DEFAULT NULL,
  `ano_conclusao`   YEAR         DEFAULT NULL,
  `em_andamento`    TINYINT(1)   NOT NULL DEFAULT 0,
  `descricao`       TEXT         DEFAULT NULL,
  `ordem`           SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_formacao_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_formacao_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: experiencias
-- ============================================================
CREATE TABLE IF NOT EXISTS `experiencias` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `cargo`           VARCHAR(200) NOT NULL,
  `empresa`         VARCHAR(200) NOT NULL,
  `tipo`            ENUM('clt','autonomo','servidor','perito_judicial','consultor','outro') NOT NULL DEFAULT 'outro',
  `cidade`          VARCHAR(100) DEFAULT NULL,
  `estado`          CHAR(2)      DEFAULT NULL,
  `data_inicio`     DATE         NOT NULL,
  `data_fim`        DATE         DEFAULT NULL,
  `atual`           TINYINT(1)   NOT NULL DEFAULT 0,
  `descricao`       TEXT         DEFAULT NULL,
  `ordem`           SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_exp_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_experiencia_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: publicacoes
-- ============================================================
CREATE TABLE IF NOT EXISTS `publicacoes` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `tipo`            ENUM('artigo','livro','capitulo','relatorio','laudo','outro') NOT NULL DEFAULT 'artigo',
  `titulo`          VARCHAR(300) NOT NULL,
  `autores`         VARCHAR(500) DEFAULT NULL,
  `veiculo`         VARCHAR(200) DEFAULT NULL COMMENT 'Revista, editora, evento',
  `ano`             YEAR         DEFAULT NULL,
  `doi`             VARCHAR(100) DEFAULT NULL,
  `url`             VARCHAR(500) DEFAULT NULL,
  `descricao`       TEXT         DEFAULT NULL,
  `ordem`           SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pub_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_publicacao_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: laudos_pericias
-- ============================================================
CREATE TABLE IF NOT EXISTS `laudos_pericias` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `tipo_pericia`    VARCHAR(150) NOT NULL,
  `vara`            VARCHAR(150) DEFAULT NULL,
  `comarca`         VARCHAR(150) DEFAULT NULL,
  `estado`          CHAR(2)      DEFAULT NULL,
  `ano`             YEAR         DEFAULT NULL,
  `descricao`       TEXT         DEFAULT NULL,
  `confidencial`    TINYINT(1)   NOT NULL DEFAULT 1,
  `ordem`           SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_laudo_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_laudo_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: idiomas
-- ============================================================
CREATE TABLE IF NOT EXISTS `idiomas` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `idioma`          VARCHAR(80)  NOT NULL,
  `nivel`           ENUM('basico','intermediario','avancado','fluente','nativo') NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_idioma_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_idioma_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: habilidades
-- ============================================================
CREATE TABLE IF NOT EXISTS `habilidades` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `curriculo_id`    INT UNSIGNED NOT NULL,
  `nome`            VARCHAR(100) NOT NULL,
  `nivel`           TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT '1=Basico 5=Expert',
  PRIMARY KEY (`id`),
  KEY `idx_hab_curriculo` (`curriculo_id`),
  CONSTRAINT `fk_habilidade_curriculo` FOREIGN KEY (`curriculo_id`) REFERENCES `curriculos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabela: log_acesso (Auditoria)
-- ============================================================
CREATE TABLE IF NOT EXISTS `log_acesso` (
  `id`          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `usuario_id`  INT UNSIGNED     DEFAULT NULL,
  `acao`        VARCHAR(100)     NOT NULL,
  `descricao`   VARCHAR(500)     DEFAULT NULL,
  `ip`          VARCHAR(45)      DEFAULT NULL,
  `user_agent`  VARCHAR(500)     DEFAULT NULL,
  `criado_em`   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_usuario` (`usuario_id`),
  KEY `idx_log_acao` (`acao`),
  KEY `idx_log_data` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Dados iniciais: Áreas de atuação
-- ============================================================
INSERT INTO `areas_atuacao` (`nome`) VALUES
  ('Contabilidade e Finanças'),
  ('Engenharia Civil'),
  ('Engenharia Elétrica'),
  ('Engenharia Mecânica'),
  ('Medicina'),
  ('Psicologia'),
  ('Informática e Tecnologia'),
  ('Meio Ambiente'),
  ('Grafologia e Documentoscopia'),
  ('Avaliação de Imóveis'),
  ('Avaliação de Veículos'),
  ('Medicina Veterinária'),
  ('Química e Toxicologia'),
  ('Agronomia'),
  ('Arquitetura'),
  ('Economia'),
  ('Administração'),
  ('Assistência Social'),
  ('Odontologia'),
  ('Farmácia');

-- ============================================================
-- Usuário administrador padrão
-- Senha: Admin@2024 (altere após o primeiro acesso!)
-- ============================================================
INSERT INTO `usuarios` (`nome`, `email`, `senha_hash`, `perfil`, `ativo`) VALUES
  ('Administrador', 'admin@peritos.local',
   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'admin', 1);
