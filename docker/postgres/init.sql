CREATE EXTENSION IF NOT EXISTS vector;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

SELECT 'CREATE DATABASE support_platform_testing OWNER saas'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'support_platform_testing')\gexec

\connect support_platform_testing
CREATE EXTENSION IF NOT EXISTS vector;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
