# Offline common-password screening

`common-passwords.sha256` is a local public denylist, not user credential data. `common-passwords.json` records the exact MIT-licensed upstream SecLists revision, source/licence hashes, filtering rule and generated-file SHA256; retain the accompanying licence.

Only 70 unique lowercase UTF-8 SHA256 hashes for entries with 15–128 Unicode codepoints are retained from the pinned 100000-entry source, using PHP mb_strlen/mb_strtolower to match runtime rules; approved password length validation rejects shorter passwords separately. Lookup uses lowercase candidate text without trimming or provider calls. No plaintext source list, user hash, password or external runtime dependency is stored here. This limited snapshot is not comprehensive breach detection or a password-strength score.

Maintenance is explicit: review a pinned upstream source/licence, verify source bytes, regenerate with documented Unicode/case rules, review retained count/hash, update CommonPasswords.php's expected digest, and run password/identity/CI checks. Keep bytes stable via repository Git attributes. Do not fetch resources during application requests or treat these fast public lookup hashes as a password storage scheme; actual account passwords use PHP Argon2id.
