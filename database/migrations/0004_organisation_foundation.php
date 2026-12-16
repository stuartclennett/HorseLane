<?php
declare(strict_types=1);

// Reviewed M2 tenant scope: no booking, horse, membership billing or provider schema.
return [
    <<<'SQL'
    CREATE TABLE organisations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL, timezone VARCHAR(64) NOT NULL,
        state VARCHAR(12) NOT NULL DEFAULT 'draft', version INT UNSIGNED NOT NULL DEFAULT 1,
        created_by BIGINT UNSIGNED NOT NULL, creation_key VARCHAR(64) NOT NULL,
        creation_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        created_at DATETIME(6) NOT NULL,
        UNIQUE KEY uq_org_creation(created_by,creation_key),
        CONSTRAINT fk_org_creator FOREIGN KEY(created_by) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT ck_org_state CHECK(state IN ('draft','active','archived'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE organisation_activities (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        type VARCHAR(12) NOT NULL, name VARCHAR(120) NOT NULL, state VARCHAR(12) NOT NULL DEFAULT 'draft',
        UNIQUE KEY uq_activity_tenant(organisation_id,id),
        CONSTRAINT fk_activity_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT ck_activity_type CHECK(type IN ('livery','club','venue')),
        CONSTRAINT ck_activity_state CHECK(state IN ('draft','ready','archived'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE locations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        name VARCHAR(120) NOT NULL, timezone VARCHAR(64) NOT NULL,
        state VARCHAR(12) NOT NULL DEFAULT 'active', version INT UNSIGNED NOT NULL DEFAULT 1,
        UNIQUE KEY uq_location_tenant(organisation_id,id),
        CONSTRAINT fk_location_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT ck_location_state CHECK(state IN ('active','archived'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE activity_locations (
        organisation_id BIGINT UNSIGNED NOT NULL, activity_id BIGINT UNSIGNED NOT NULL, location_id BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY(organisation_id,activity_id,location_id),
        CONSTRAINT fk_activity_location_activity FOREIGN KEY(organisation_id,activity_id) REFERENCES organisation_activities(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT fk_activity_location_location FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE facility_types (code VARCHAR(24) NOT NULL PRIMARY KEY,label VARCHAR(80) NOT NULL)
    ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    "INSERT INTO facility_types(code,label) VALUES ('indoor_arena','Indoor arena'),('outdoor_school','Outdoor school'),('horse_shower','Horse shower')",
    <<<'SQL'
    CREATE TABLE facilities (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        location_id BIGINT UNSIGNED NOT NULL, type_code VARCHAR(24) NOT NULL, name VARCHAR(120) NOT NULL,
        state VARCHAR(12) NOT NULL DEFAULT 'active', version INT UNSIGNED NOT NULL DEFAULT 1,
        UNIQUE KEY uq_facility_tenant(organisation_id,id),
        CONSTRAINT fk_facility_location FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT fk_facility_type FOREIGN KEY(type_code) REFERENCES facility_types(code) ON DELETE RESTRICT,
        CONSTRAINT ck_facility_state CHECK(state IN ('active','archived'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE role_templates (
        code VARCHAR(24) NOT NULL, version INT UNSIGNED NOT NULL, label VARCHAR(80) NOT NULL,
        PRIMARY KEY(code,version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    "INSERT INTO role_templates(code,version,label) VALUES ('owner',1,'Organisation owner'),('reader',1,'Organisation reader'),('location_manager',1,'Location manager')",
    <<<'SQL'
    CREATE TABLE role_template_capabilities (
        role_code VARCHAR(24) NOT NULL, role_version INT UNSIGNED NOT NULL, capability VARCHAR(64) NOT NULL,
        PRIMARY KEY(role_code,role_version,capability),
        CONSTRAINT fk_template_cap FOREIGN KEY(role_code,role_version) REFERENCES role_templates(code,version) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    "INSERT INTO role_template_capabilities VALUES ('owner',1,'organisation.read'),('owner',1,'organisation.manage'),('owner',1,'activity.read'),('owner',1,'activity.manage'),('owner',1,'location.read'),('owner',1,'location.manage'),('owner',1,'facility.read'),('owner',1,'facility.manage'),('owner',1,'contact.read'),('owner',1,'contact.manage'),('owner',1,'contact_link.approve'),('owner',1,'staff.read'),('owner',1,'staff.invite'),('owner',1,'staff.grant'),('owner',1,'staff.revoke'),('owner',1,'entitlement.read'),('reader',1,'organisation.read'),('reader',1,'activity.read'),('reader',1,'location.read'),('reader',1,'facility.read'),('location_manager',1,'location.read'),('location_manager',1,'location.manage'),('location_manager',1,'facility.read'),('location_manager',1,'facility.manage')",
    <<<'SQL'
    CREATE TABLE organisation_access_assignments (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        account_id BIGINT UNSIGNED NOT NULL, role_code VARCHAR(24) NOT NULL, role_version INT UNSIGNED NOT NULL,
        location_id BIGINT UNSIGNED NULL, starts_at DATETIME(6) NOT NULL, ends_at DATETIME(6) NULL,
        revoked_at DATETIME(6) NULL, granted_by BIGINT UNSIGNED NOT NULL,
        UNIQUE KEY uq_assignment_tenant(organisation_id,id), KEY ix_assignment_actor(account_id,organisation_id,revoked_at),
        CONSTRAINT fk_assignment_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT fk_assignment_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT fk_assignment_grantor FOREIGN KEY(granted_by) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT fk_assignment_role FOREIGN KEY(role_code,role_version) REFERENCES role_templates(code,version) ON DELETE RESTRICT,
        CONSTRAINT fk_assignment_location FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT ck_assignment_scope CHECK((role_code='location_manager' AND location_id IS NOT NULL) OR (role_code IN ('owner','reader') AND location_id IS NULL)),
        CONSTRAINT ck_assignment_period CHECK(ends_at IS NULL OR ends_at>starts_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE assignment_capabilities (
        organisation_id BIGINT UNSIGNED NOT NULL, assignment_id BIGINT UNSIGNED NOT NULL, capability VARCHAR(64) NOT NULL,
        PRIMARY KEY(organisation_id,assignment_id,capability),
        CONSTRAINT fk_assignment_capability FOREIGN KEY(organisation_id,assignment_id) REFERENCES organisation_access_assignments(organisation_id,id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE contacts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        name VARCHAR(120) NOT NULL, email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NULL,
        independent_claim_allowed TINYINT NOT NULL DEFAULT 1, active_link_id BIGINT UNSIGNED NULL,
        UNIQUE KEY uq_contact_tenant(organisation_id,id),
        CONSTRAINT fk_contact_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT ck_contact_claim CHECK(independent_claim_allowed IN (0,1))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE contact_links (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        contact_id BIGINT UNSIGNED NOT NULL, person_id BIGINT UNSIGNED NOT NULL,
        consented_by BIGINT UNSIGNED NOT NULL, confirmed_by BIGINT UNSIGNED NOT NULL,
        starts_at DATETIME(6) NOT NULL, ends_at DATETIME(6) NULL,
        UNIQUE KEY uq_contact_link(organisation_id,contact_id,id),
        CONSTRAINT fk_link_contact FOREIGN KEY(organisation_id,contact_id) REFERENCES contacts(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT fk_link_person FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
        CONSTRAINT fk_link_consent FOREIGN KEY(consented_by) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT fk_link_confirmation FOREIGN KEY(confirmed_by) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT ck_link_period CHECK(ends_at IS NULL OR ends_at>starts_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    'ALTER TABLE contacts ADD CONSTRAINT fk_contact_active_link FOREIGN KEY(organisation_id,id,active_link_id) REFERENCES contact_links(organisation_id,contact_id,id) ON DELETE RESTRICT',
    <<<'SQL'
    CREATE TABLE invitations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        contact_id BIGINT UNSIGNED NOT NULL, issuer_account_id BIGINT UNSIGNED NOT NULL,
        recipient_email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        role_code VARCHAR(24) NULL, location_id BIGINT UNSIGNED NULL,
        claimant_account_id BIGINT UNSIGNED NULL, link_consent TINYINT NOT NULL DEFAULT 0, grant_consent TINYINT NOT NULL DEFAULT 0,
        state VARCHAR(12) NOT NULL DEFAULT 'issued', expires_at DATETIME(6) NOT NULL,
        created_at DATETIME(6) NOT NULL, confirmed_at DATETIME(6) NULL,
        UNIQUE KEY uq_invitation_tenant(organisation_id,id), KEY ix_invitation_expiry(expires_at),
        CONSTRAINT fk_invitation_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT fk_invitation_contact FOREIGN KEY(organisation_id,contact_id) REFERENCES contacts(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT fk_invitation_issuer FOREIGN KEY(issuer_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT fk_invitation_claimant FOREIGN KEY(claimant_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT fk_invitation_location FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT ck_invitation_role CHECK(role_code IS NULL OR role_code IN ('reader','location_manager')),
        CONSTRAINT ck_invitation_scope CHECK(CASE WHEN role_code IS NULL THEN location_id IS NULL WHEN role_code='location_manager' THEN location_id IS NOT NULL ELSE location_id IS NULL END),
        CONSTRAINT ck_invitation_state CHECK(state IN ('issued','consented','confirmed','revoked')),
        CONSTRAINT ck_invitation_consent CHECK(link_consent IN (0,1) AND grant_consent IN (0,1))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE activity_entitlements (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        activity_id BIGINT UNSIGNED NOT NULL, feature VARCHAR(40) NOT NULL, source VARCHAR(20) NOT NULL,
        starts_at DATETIME(6) NOT NULL, ends_at DATETIME(6) NULL, revoked_at DATETIME(6) NULL,
        CONSTRAINT fk_entitlement_activity FOREIGN KEY(organisation_id,activity_id) REFERENCES organisation_activities(organisation_id,id) ON DELETE RESTRICT,
        CONSTRAINT ck_entitlement_source CHECK(source='synthetic'),
        CONSTRAINT ck_entitlement_feature CHECK(feature='activity.enable'),
        CONSTRAINT ck_entitlement_period CHECK(ends_at IS NULL OR ends_at>starts_at),
        KEY ix_entitlement_activity(organisation_id,activity_id,feature)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE setup_operations (
        organisation_id BIGINT UNSIGNED NOT NULL, operation_key VARCHAR(64) NOT NULL, actor_id BIGINT UNSIGNED NOT NULL,
        payload_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, result_json TEXT NOT NULL,
        PRIMARY KEY(organisation_id,operation_key),
        CONSTRAINT fk_operation_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT fk_operation_actor FOREIGN KEY(actor_id) REFERENCES accounts(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE organisation_audit_events (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
        actor_id BIGINT UNSIGNED NOT NULL, event_key VARCHAR(40) NOT NULL, target_id BIGINT UNSIGNED NULL,
        created_at DATETIME(6) NOT NULL,
        CONSTRAINT fk_org_audit_org FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
        CONSTRAINT fk_org_audit_actor FOREIGN KEY(actor_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        KEY ix_org_audit(organisation_id,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
];
