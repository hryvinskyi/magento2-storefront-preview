# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-27

### Added
- `SignedAddressInterface`: addresses that open a page of the storefront for an editor alone. Each one is signed with
  the encryption key of the installation, holds for 12 hours, and names a subject, a store view, the editor's origin, a
  visit and facts of the consumer. A consumer declares a virtual type of `Model\Address\SignedAddress`, or asks
  `SignedAddressFactoryInterface`.
- `DraftAddressInterface`: the token of a draft in an address.
- `KeptDraftsInterface`: a draft that is not saved, kept in the application cache for 15 minutes under a token that
  reads one subject alone.
- `PreviewVisitFactoryInterface`: a customer group and a day, and a refusal that names the fact that is wrong.
- `PreviewAccessInterface` and `PreviewHeadersInterface`: 404 for an address that is not signed, 410 for a draft that is
  no longer kept, and the headers of every answer.
- `PreviewScriptInterface`: the settings and the tag of the script in the frame. `PreviewScriptFactoryInterface` makes one
  that prints the settings with the serializer of the consumer.
- `frontend/preview-protocol`: the messages between the editor and the frame, in TypeScript, with a table for the
  messages of one consumer.
- `frontend/preview-frame`: the frame's side in TypeScript. It hears the editor alone, shows a newer draft in place,
  reports a picked part, and outlines the one the editor chose.
