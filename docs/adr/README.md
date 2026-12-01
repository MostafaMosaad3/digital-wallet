# Architecture Decision Records

The design decisions for the Digital Wallet challenge, agreed before implementation.

| #    | Decision                                                                       |
|------|--------------------------------------------------------------------------------|
| 0001 | [Receive webhooks through an inbox](0001-inbox-for-incoming-webhooks.md)       |
| 0002 | [Parse each bank with Strategy and Factory](0002-bank-parsers-strategy-and-factory.md) |
| 0003 | [Pass data between layers with DTOs](0003-dtos-between-layers.md)              |
| 0004 | [Process webhooks in independent parallel chunks](0004-independent-parallel-chunks.md) |
| 0005 | [Build the payment XML with a Builder](0005-payment-xml-builder.md)            |
| 0006 | [Detect duplicate transactions with a signature](0006-duplicate-transaction-signature.md) |
| 0007 | [Failed chunks and webhook statuses](0007-failed-chunks-and-statuses.md)       |
| 0008 | [Sweeper for stuck work](0008-sweeper-for-stuck-work.md)                       |
| 0009 | [Pause and resume ingestion](0009-pause-and-resume.md)                         |
| 0010 | [Verify webhook signatures](0010-webhook-signature.md)                       |
