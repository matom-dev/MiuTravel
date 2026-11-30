# Five chapter revision contract

Retained reference: /Users/macair2020/Documents/Projects/bao_cao_tot_nghiep/Bao_cao_tot_nghiep_Le_Toan_Trung.docx
SHA256: ee69ea944e249f956bac4648c13a20ff90719264b513047baab73c27599aeddd
Existing visual evidence: render-final, 90 pages. Existing QA summary: qa_final_summary.json.
Prior page/style contract: artifact.md. Retain the cover, Times New Roman hierarchy, A4 margins and three numbering sections from the existing report.

User revision dated 29 November 2026 supersedes the six chapter structure and the previous prohibition on image placeholders. Required chapters: overview and motivation; research on technologies and tools; requirements, data and UI design; application results including UI, statistics and running evidence; conclusions, completed work, limits and future development.

The report body and its indexes are editable slots. Move technical interaction descriptions into chapter 3, expand interface design there, and build chapter 4 around a complete role-based screen inventory. Replace all four visible UI wireframes with explicitly requested empty screenshot frames. Each frame is a native single-cell Word table with minimum rather than fixed height, an editable center instruction, and a numbered figure caption. It may grow when the user inserts an actual screenshot. These intentional image insertion containers are an exception to narrative table layout; they are not data tables or boxed summaries. Use two screenshot slots per page when space permits. Do not invent screenshots, runtime outcomes or measurements.

Preserve the original report unchanged. Write a new file ending in _5_chuong.docx. Preserve the factual project identity, 26 core use cases, 93 support functions and 33-table/347-column data dictionary. Recompute heading, figure and table numbers and all contents page references. Retain primary-source citations and access dates as previously verified, since this is a structural revision rather than a fresh literature search.

Opaque parts retained from the report reference include theme, font table, numbering and pre-existing media. Existing unused media may remain in the package but must not appear in the revised visible body. Styles, body, footers, metadata and field settings are editable. The current original outline at Documents/BM02_De cuong CT.docx has been saved since the first task; therefore this revision uses the delivered report as its immutable design authority instead of modifying or assuming the earlier outline hash.

Shipping gate: render with bundled LibreOffice through render_docx.py; inspect every page image at original scale; update static contents using rendered page positions; verify all five chapters, screenshot frames and captions, data coverage, links and footer numbering. Do not deliver QA PDFs or page PNGs.
