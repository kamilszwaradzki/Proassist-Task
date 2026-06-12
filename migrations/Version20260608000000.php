<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260608000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema: device, technician, app_user, ticket, ticket_history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE device (
                id             SERIAL          NOT NULL,
                serial_number  VARCHAR(100)    NOT NULL,
                model          VARCHAR(200)    NOT NULL,
                customer_name  VARCHAR(200)    NOT NULL,
                created_at     TIMESTAMP(0)    NOT NULL,
                PRIMARY KEY(id)
            )'
        );
        $this->addSql('CREATE UNIQUE INDEX UNIQ_device_serial ON device (serial_number)');

        $this->addSql(
            'CREATE TABLE technician (
                id          SERIAL       NOT NULL,
                first_name  VARCHAR(100) NOT NULL,
                last_name   VARCHAR(100) NOT NULL,
                email       VARCHAR(180) NOT NULL,
                active      BOOLEAN      NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )'
        );
        $this->addSql('CREATE UNIQUE INDEX UNIQ_technician_email ON technician (email)');

        $this->addSql(
            'CREATE TABLE app_user (
                id              SERIAL       NOT NULL,
                technician_id   INT          DEFAULT NULL,
                email           VARCHAR(180) NOT NULL,
                roles           JSON         NOT NULL,
                password        VARCHAR(255) NOT NULL,
                PRIMARY KEY(id),
                CONSTRAINT FK_user_technician FOREIGN KEY (technician_id)
                    REFERENCES technician (id) ON DELETE SET NULL
            )'
        );
        $this->addSql('CREATE UNIQUE INDEX UNIQ_user_email ON app_user (email)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_user_technician ON app_user (technician_id)');

        $this->addSql(
            'CREATE TABLE ticket (
                id                      SERIAL       NOT NULL,
                device_id               INT          NOT NULL,
                assigned_technician_id  INT          DEFAULT NULL,
                title                   VARCHAR(255) NOT NULL,
                description             TEXT         NOT NULL,
                priority                VARCHAR(20)  NOT NULL,
                status                  VARCHAR(20)  NOT NULL,
                created_at              TIMESTAMP(0) NOT NULL,
                updated_at              TIMESTAMP(0) NOT NULL,
                closed_at               TIMESTAMP(0) DEFAULT NULL,
                PRIMARY KEY(id),
                CONSTRAINT FK_ticket_device FOREIGN KEY (device_id)
                    REFERENCES device (id),
                CONSTRAINT FK_ticket_technician FOREIGN KEY (assigned_technician_id)
                    REFERENCES technician (id) ON DELETE SET NULL
            )'
        );
        $this->addSql('CREATE INDEX IDX_ticket_status   ON ticket (status)');
        $this->addSql('CREATE INDEX IDX_ticket_priority ON ticket (priority)');

        $this->addSql(
            'CREATE TABLE ticket_history (
                id          SERIAL       NOT NULL,
                ticket_id   INT          NOT NULL,
                old_status  VARCHAR(20)  DEFAULT NULL,
                new_status  VARCHAR(20)  NOT NULL,
                changed_at  TIMESTAMP(0) NOT NULL,
                changed_by  VARCHAR(180) NOT NULL,
                PRIMARY KEY(id),
                CONSTRAINT FK_history_ticket FOREIGN KEY (ticket_id)
                    REFERENCES ticket (id) ON DELETE CASCADE
            )'
        );
        $this->addSql('CREATE INDEX IDX_history_ticket ON ticket_history (ticket_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ticket_history');
        $this->addSql('DROP TABLE ticket');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE technician');
        $this->addSql('DROP TABLE device');
    }
}
