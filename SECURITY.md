# Security Policy

## Supported versions

Only the latest release receives security fixes.

## Reporting a vulnerability

Please report vulnerabilities privately using GitHub's
[private vulnerability reporting](https://github.com/mlocati/ip-lib/security/advisories/new).
Do not open public issues for security problems.

A good report includes:
- the affected version;
- a minimal PoC using the public API;
- the expected result and the actual result;
- a realistic scenario where an application using IPLib correctly is affected.

## What is not a vulnerability

- Behavior that is documented in the README, including the effect (or absence) of `ParseStringFlag` flags.
- Differences from other parsers (`inet_aton`, `inet_pton`, `filter_var`, browsers, ...) when the README documents how IPLib behaves and how to align it.
- Problems that only occur when an application validates a string with IPLib but then uses the original string instead of the value returned by IPLib.
- Missing hardening, or suggestions to make the defaults stricter.

These are welcome as regular issues or pull requests.

## Automated and AI-assisted reports

If you used automated tools or AI to find or write the issue, please say so.
Reports must be verified by a human against the current release before being submitted.
Unverified or bulk-generated reports may be closed without further reply.

## Credits

Reporters of confirmed vulnerabilities are credited in the advisory, unless they ask otherwise.
Reports that fall under "What is not a vulnerability" do not lead to an advisory.
