# Security Policy

PHP Replay handles HTTP requests and responses, which may contain credentials,
session identifiers, personal data, and other sensitive information. Please read
the recording safety guidance below before using the package.

## Supported versions

Security fixes are provided for the latest stable minor release. Until the first
stable release is published, the `main` branch is the only supported version.

| Version | Security support |
| --- | --- |
| Latest stable minor | Yes |
| `main` before the first stable release | Yes |
| Older releases | No |

When a security fix is released, users should upgrade to the patched version as
soon as possible. Backports to older releases are not guaranteed.

## Reporting a vulnerability

Do not disclose a suspected vulnerability in a public GitHub issue, discussion,
pull request, recording, or test fixture.

Report it privately through
[GitHub Security Advisories](https://github.com/TeoX40/php-replay/security/advisories/new).
Include, when possible:

- the affected PHP Replay version or commit;
- the affected component and configuration;
- clear reproduction steps or a minimal proof of concept;
- the security impact and realistic attack scenario;
- any suggested mitigation;
- whether the report or related information has been shared elsewhere.

Remove real credentials, tokens, cookies, and personal data from the report. Use
clearly fake values in reproductions.

You can expect an acknowledgement within 72 hours and an initial assessment
within 7 days. For a confirmed issue, status updates will normally be provided at
least every 14 days until remediation or coordinated disclosure. These are
targets rather than guarantees and may vary with severity and complexity.

Please allow reasonable time to investigate and release a fix before public
disclosure. We will coordinate the disclosure date and credit with the reporter,
unless anonymity is requested. A GitHub Security Advisory and CVE will be used
when appropriate.

## Scope

Examples of issues that are in scope include:

- secrets or sensitive HTTP data bypassing documented redaction;
- replay requests escaping the configured target or trust boundary;
- unsafe HTTP methods running without the documented opt-in;
- crafted recording files causing code execution, path traversal, or unintended
  file access;
- vulnerabilities in the Symfony or Laravel integrations that weaken PHP
  Replay security guarantees.

Reports about unsupported versions, vulnerabilities exclusively in third-party
dependencies, social engineering, denial of service requiring unrealistic
resources, or attacks that already require full control of the host are generally
out of scope. Dependency vulnerabilities should normally be reported to the
affected upstream project, unless PHP Replay makes them exploitable in a distinct
way.

## Recording safety

Treat every recording as sensitive until you have inspected it. Automatic
redaction is defense in depth, not a guarantee that every application-specific
secret will be recognized.

- Record only in environments and against systems you are authorized to access.
- Use synthetic or non-production data whenever possible.
- Configure redaction for application-specific headers and fields.
- Review every generated recording before committing, sharing, or publishing it.
- Keep the recording directory out of version control unless its contents have
  been explicitly approved.
- Never commit credentials, authorization headers, cookies, session IDs, API
  tokens, private keys, personal data, or production response payloads.
- If a secret is recorded, delete it from the recording and Git history, revoke
  or rotate it immediately, and follow your incident-response process.
- Restrict filesystem and CI artifact access because recordings may remain
  sensitive even after redaction.

Replay may send recorded request data to the configured target. Verify the
target, recording contents, and method-safety settings before running untrusted
or externally supplied recordings. Never replay an untrusted recording with
unsafe methods enabled.
