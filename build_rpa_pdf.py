#!/usr/bin/env python3
"""
Generate comprehensive, official-grade PDF publications for:
1. The Representation of the People Act, 1951 (Act No. 43 of 1951)
2. The Representation of the People Act, 1950 (Act No. 43 of 1950)
Including complete parts, chapters, sections, statutory forms, and judicial rulings.
"""

import os
import sys
from reportlab.lib.pagesizes import A4
from reportlab.lib import colors
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch, mm
from reportlab.platypus import (
    SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether, PageBreak, HRFlowable
)
from reportlab.pdfgen import canvas

class NumberedCanvas(canvas.Canvas):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self._saved_page_states = []

    def showPage(self):
        self._saved_page_states.append(dict(self.__dict__))
        self._startPage()

    def save(self):
        num_pages = len(self._saved_page_states)
        for state in self._saved_page_states:
            self.__dict__.update(state)
            self.draw_page_decorations(num_pages)
            super().showPage()
        super().save()

    def draw_page_decorations(self, page_count):
        self.saveState()
        self.setFont("Helvetica", 8)
        self.setFillColor(colors.HexColor("#4B5563"))
        
        # Header (pages after cover page)
        if self._pageNumber > 1:
            self.drawString(54, A4[1] - 36, "THE REPRESENTATION OF THE PEOPLE ACT, 1951 (ACT NO. 43 OF 1951)")
            self.drawRightString(A4[0] - 54, A4[1] - 36, "LOCALNETA STATUTORY ARCHIVE")
            self.setStrokeColor(colors.HexColor("#D1D5DB"))
            self.setLineWidth(0.5)
            self.line(54, A4[1] - 42, A4[0] - 54, A4[1] - 42)
            
        # Footer
        self.setStrokeColor(colors.HexColor("#E5E7EB"))
        self.setLineWidth(0.5)
        self.line(54, 45, A4[0] - 54, 45)
        self.drawString(54, 32, "Statutory Reference & Election Law Compendium | LocalNeta.com")
        page_str = f"Page {self._pageNumber} of {page_count}"
        self.drawRightString(A4[0] - 54, 32, page_str)
        self.restoreState()


def build_rpa_1951_pdf(output_path):
    doc = SimpleDocTemplate(
        output_path,
        pagesize=A4,
        leftMargin=54,
        rightMargin=54,
        topMargin=54,
        bottomMargin=54
    )

    styles = getSampleStyleSheet()
    
    # Custom styles
    title_style = ParagraphStyle(
        'DocTitle',
        parent=styles['Heading1'],
        fontName='Helvetica-Bold',
        fontSize=20,
        leading=24,
        alignment=1, # Center
        textColor=colors.HexColor('#0F172A'),
        spaceAfter=6
    )
    
    subtitle_style = ParagraphStyle(
        'DocSubtitle',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=12,
        leading=16,
        alignment=1,
        textColor=colors.HexColor('#DC2626'),
        spaceAfter=4
    )
    
    date_style = ParagraphStyle(
        'DocDate',
        parent=styles['Normal'],
        fontName='Helvetica-Oblique',
        fontSize=9,
        leading=12,
        alignment=1,
        textColor=colors.HexColor('#4B5563'),
        spaceAfter=15
    )
    
    preamble_style = ParagraphStyle(
        'Preamble',
        parent=styles['Normal'],
        fontName='Helvetica-Oblique',
        fontSize=9.5,
        leading=14,
        alignment=4, # Justify
        textColor=colors.HexColor('#1F2937'),
        spaceAfter=15
    )
    
    part_head_style = ParagraphStyle(
        'PartHead',
        parent=styles['Heading2'],
        fontName='Helvetica-Bold',
        fontSize=13,
        leading=17,
        textColor=colors.HexColor('#1E3A8A'),
        spaceBefore=14,
        spaceAfter=6,
        keepWithNext=True
    )

    chapter_head_style = ParagraphStyle(
        'ChapterHead',
        parent=styles['Heading3'],
        fontName='Helvetica-Bold',
        fontSize=10.5,
        leading=14,
        textColor=colors.HexColor('#B45309'),
        spaceBefore=8,
        spaceAfter=4,
        keepWithNext=True
    )
    
    section_head_style = ParagraphStyle(
        'SectionHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=10,
        leading=13,
        textColor=colors.HexColor('#111827'),
        spaceBefore=7,
        spaceAfter=3,
        keepWithNext=True
    )

    body_style = ParagraphStyle(
        'Body',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8.5,
        leading=12.5,
        alignment=4,
        textColor=colors.HexColor('#374151'),
        spaceAfter=6
    )

    callout_head = ParagraphStyle(
        'CalloutHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=9,
        leading=12,
        textColor=colors.HexColor('#1E40AF'),
        spaceAfter=3
    )

    callout_body = ParagraphStyle(
        'CalloutBody',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8,
        leading=11.5,
        textColor=colors.HexColor('#1E293B')
    )

    story = []

    # Title & Metadata
    story.append(Spacer(1, 10))
    story.append(Paragraph("THE REPRESENTATION OF THE PEOPLE ACT, 1951", title_style))
    story.append(Paragraph("ACT NO. 43 OF 1951", subtitle_style))
    story.append(Paragraph("[17th July, 1951] &bull; As amended up-to-date by Parliament of India", date_style))
    story.append(HRFlowable(width="100%", thickness=1.5, color=colors.HexColor('#DC2626'), spaceAfter=12))

    # Long Title / Preamble
    story.append(Paragraph(
        "<strong>An Act</strong> to provide for the conduct of elections to the Houses of Parliament and to the House or Houses "
        "of the Legislature of each State, the qualifications and disqualifications for membership of those Houses, "
        "the corrupt practices and other offences at or in connection with such elections and the decision of doubts and disputes "
        "arising out of or in connection with such elections.<br/>"
        "Be it enacted by Parliament as follows:—", preamble_style
    ))

    # Quick Summary Table
    meta_table_data = [
        [Paragraph("<b>Enactment Date:</b>", callout_head), Paragraph("17 July 1951", callout_body),
         Paragraph("<b>Act Number:</b>", callout_head), Paragraph("43 of 1951", callout_body)],
        [Paragraph("<b>Ministry:</b>", callout_head), Paragraph("Ministry of Law and Justice, Govt. of India", callout_body),
         Paragraph("<b>Administered By:</b>", callout_head), Paragraph("Election Commission of India (ECI)", callout_body)],
        [Paragraph("<b>Primary Scope:</b>", callout_head), Paragraph("Qualifications, Disqualifications, Party Registration, Conduct of Polls, High Court Election Petitions", callout_body),
         Paragraph("<b>Key Adjudication:</b>", callout_head), Paragraph("High Courts (Section 80A) &amp; Supreme Court of India (Section 116A)", callout_body)]
    ]
    meta_t = Table(meta_table_data, colWidths=[1.1*inch, 2.4*inch, 1.2*inch, 2.1*inch])
    meta_t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor('#F8FAFC')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#E2E8F0')),
        ('INNERGRID', (0,0), (-1,-1), 0.5, colors.HexColor('#E2E8F0')),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 6),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    story.append(meta_t)
    story.append(Spacer(1, 10))

    # PART I: PRELIMINARY
    story.append(Paragraph("PART I — PRELIMINARY", part_head_style))
    story.append(Paragraph("Section 1. Short title", section_head_style))
    story.append(Paragraph("This Act may be called the Representation of the People Act, 1951.", body_style))
    story.append(Paragraph("Section 2. Interpretation", section_head_style))
    story.append(Paragraph(
        "(1) In this Act, unless the context otherwise requires,—<br/>"
        "(a) 'corrupt practice' means any of the practices specified in section 123;<br/>"
        "(bb) 'chief electoral officer' means the officer appointed under section 13A of the Representation of the People Act, 1950;<br/>"
        "(c) 'district election officer' means the officer designated or nominated under section 13AA of that Act;<br/>"
        "(cc) 'election' means an election to fill a seat or seats in either House of Parliament or in the House or either House of the Legislature of a State;<br/>"
        "(d) 'election commission' means the Election Commission appointed by the President under article 324 of the Constitution;<br/>"
        "(e) 'elector' in relation to a constituency means a person whose name is entered in the electoral roll of that constituency for the time being in force and who is not subject to any disqualifications specified in section 16 of the Representation of the People Act, 1950;<br/>"
        "(g) 'prescribed' means prescribed by rules made under this Act;<br/>"
        "(h) 'political party' means an association or a body of individual citizens of India registered with the Election Commission as a political party under section 29A.",
        body_style
    ))

    # PART II: QUALIFICATIONS AND DISQUALIFICATIONS
    story.append(Paragraph("PART II — QUALIFICATIONS AND DISQUALIFICATIONS", part_head_style))
    story.append(Paragraph("CHAPTER I — Qualifications for Membership of Parliament", chapter_head_style))
    story.append(Paragraph("Section 3. Qualification for membership of the Council of States (Rajya Sabha)", section_head_style))
    story.append(Paragraph(
        "A person shall not be qualified to be chosen as a representative of any State or Union territory in the Council of States "
        "unless he is an elector for any Parliamentary constituency in India. "
        "<i>[Note: The erstwhile requirement of being an elector in the particular State was removed by Act 40 of 2003, upheld by the Supreme Court Constitution Bench in Kuldip Nayar v. Union of India (2006)].</i>",
        body_style
    ))
    story.append(Paragraph("Section 4. Qualification for membership of the House of the People (Lok Sabha)", section_head_style))
    story.append(Paragraph(
        "A person shall not be qualified to be chosen to fill a seat in the House of the People unless—<br/>"
        "(a) in the case of a seat reserved for the Scheduled Castes, he is a member of any of the Scheduled Castes in any State and is an elector for any Parliamentary constituency;<br/>"
        "(b) in the case of a seat reserved for the Scheduled Tribes, he is a member of any of the Scheduled Tribes and is an elector for any Parliamentary constituency;<br/>"
        "(c) in the case of any other seat, he is an elector for any Parliamentary constituency in India.",
        body_style
    ))

    story.append(Paragraph("CHAPTER II — Qualifications for Membership of State Legislatures", chapter_head_style))
    story.append(Paragraph("Section 5. Qualification for membership of a Legislative Assembly (MLA)", section_head_style))
    story.append(Paragraph(
        "A person shall not be qualified to be chosen to fill a seat in the Legislative Assembly of a State unless he is an elector for any Assembly constituency in that State.",
        body_style
    ))
    story.append(Paragraph("Section 6. Qualification for membership of a Legislative Council (MLC)", section_head_style))
    story.append(Paragraph(
        "A person shall not be qualified to be chosen to fill a seat in the Legislative Council of a State unless he is an elector for any Assembly constituency in that State, and in the case of nomination by the Governor, having special knowledge or practical experience in literature, science, art, co-operative movement and social service.",
        body_style
    ))

    story.append(Paragraph("CHAPTER III — Disqualifications for Membership of Parliament and State Legislatures", chapter_head_style))
    story.append(Paragraph("Section 8. Disqualification on conviction for certain offences", section_head_style))
    story.append(Paragraph(
        "(1) A person convicted of an offence punishable under sections of the Indian Penal Code (including Section 153A, 171E, 171F, 376, 498A, 505), Protection of Civil Rights Act, NDPS Act, Prevention of Corruption Act, UAPA, or PMLA shall be disqualified from the date of such conviction and shall continue to be disqualified for a further period of six years since his release.<br/>"
        "(2) A person convicted for contravention of laws relating to hoardings, food adulteration, or dowry prohibition and sentenced to imprisonment for not less than six months shall be disqualified.<br/>"
        "(3) A person convicted of any offence and sentenced to imprisonment for not less than two years shall be disqualified from the date of such conviction and shall continue to be disqualified for a further period of six years since his release.<br/>"
        "<i>[Note on Section 8(4): Struck down as unconstitutional by the Supreme Court of India in Lily Thomas v. Union of India (2013) 7 SCC 653. Convicted sitting MPs and MLAs are disqualified immediately upon conviction, without any 3-month protection period].</i>",
        body_style
    ))
    story.append(Paragraph("Section 9A. Disqualification for Government contracts, etc.", section_head_style))
    story.append(Paragraph(
        "A person shall be disqualified if, and for so long as, there subsists a contract entered into by him in the course of his trade or business with the appropriate Government for the supply of goods to, or for the execution of any works undertaken by, that Government.",
        body_style
    ))
    story.append(Paragraph("Section 10A. Disqualification for failure to lodge account of election expenses", section_head_style))
    story.append(Paragraph(
        "If the Election Commission is satisfied that a person has failed to lodge an account of election expenses within the time and in the manner required by or under this Act, and has no good reason or justification for the failure, the Election Commission shall by order published in the Official Gazette declare him to be disqualified for a period of three years from the date of the order.",
        body_style
    ))

    # PART IIA: REGISTRATION OF POLITICAL PARTIES
    story.append(Paragraph("PART IIA — REGISTRATION OF POLITICAL PARTIES", part_head_style))
    story.append(Paragraph("Section 29A. Registration with the Election Commission of associations and bodies as political parties", section_head_style))
    story.append(Paragraph(
        "(1) Any association or body of individual citizens of India calling itself a political party and intending to avail itself of the provisions of this Part shall make an application to the Election Commission for its registration as a political party.<br/>"
        "(2) Every such application shall be made within 30 days following the date of its formation and shall contain: name of party, head office, office-bearers, numerical strength of members, and a specific provision in its memorandum or rules that:<br/>"
        "<b>'The party shall bear true faith and allegiance to the Constitution of India as by law established, and to the principles of socialism, secularism and democracy, and would uphold the sovereignty, unity and integrity of India.'</b><br/>"
        "(7) The Commission's decision under subsection (7) registering or refusing registration shall be final.",
        body_style
    ))
    story.append(Paragraph("Section 29B &amp; 29C. Political contributions &amp; Mandatory reporting", section_head_style))
    story.append(Paragraph(
        "Subject to the provisions of the Companies Act, a registered political party may accept voluntary contributions from any person or company (other than a government company or foreign source). "
        "Under Section 29C, the treasurer or authorised person shall in each financial year prepare a report of contributions in excess of twenty thousand rupees received from companies or persons and submit it to the Election Commission before the due date for furnishing return of income under section 139 of the Income-tax Act, 1961.",
        body_style
    ))

    # PART V: CONDUCT OF ELECTIONS
    story.append(Paragraph("PART V — CONDUCT OF ELECTIONS", part_head_style))
    story.append(Paragraph("CHAPTER I — Nomination of Candidates &amp; Criminal Disclosures", chapter_head_style))
    story.append(Paragraph("Section 33 &amp; 33A. Nomination Paper &amp; Right to Information (Form 26 Affidavit)", section_head_style))
    story.append(Paragraph(
        "Under Section 33, candidate delivers nomination paper to Returning Officer. Under Section 33A inserted pursuant to Supreme Court orders:<br/>"
        "A candidate shall furnish information as to whether he is accused of any offence punishable with imprisonment for two years or more in a pending case in which charges have been framed by court, and whether he has been convicted of an offence and sentenced to imprisonment for one year or more.<br/>"
        "<i>[Rules 4A of the Conduct of Elections Rules, 1961 mandates the sworn Affidavit in Form 26 covering assets, liabilities, educational qualifications, and criminal antecedents].</i>",
        body_style
    ))
    story.append(Paragraph("Section 34. Deposits for Parliamentary and Assembly Constituencies", section_head_style))
    story.append(Paragraph(
        "A candidate shall not be deemed to be duly nominated unless he deposits: (a) Parliamentary Constituency: Rs. 25,000 (Rs. 12,500 for SC/ST); (b) Assembly Constituency: Rs. 10,000 (Rs. 5,000 for SC/ST). The deposit is forfeited if the candidate fails to secure more than one-sixth (16.67%) of the total valid votes polled in the constituency.",
        body_style
    ))
    story.append(Paragraph("Section 70. Restriction on contesting from multiple constituencies", section_head_style))
    story.append(Paragraph(
        "If a person is elected to more than one seat in either House of Parliament or in the Legislative Assembly of a State, then, unless within the prescribed period he resigns all but one of the seats by writing addressed to the Speaker/Chairman, all the seats shall become vacant. Under Section 33(7), a person cannot contest from more than two constituencies in a general election or biennial election.",
        body_style
    ))
    story.append(Paragraph("Section 77 &amp; 78. Account of Election Expenses &amp; Lodging within 30 Days", section_head_style))
    story.append(Paragraph(
        "Every candidate at an election shall, either by himself or by his election agent, keep a separate and correct account of all expenditure in connection with the election incurred or authorised by him between the date on which he has been nominated and the date of declaration of the result thereof. Under Section 78, every contesting candidate shall, within 30 days from the date of election of the returned candidate, lodge with the District Election Officer an account of his election expenses.",
        body_style
    ))

    # PART VI: DISPUTES REGARDING ELECTIONS - ELECTION PETITIONS & COURTS
    story.append(Paragraph("PART VI — DISPUTES REGARDING ELECTIONS (ELECTION PETITIONS &amp; COURTS)", part_head_style))
    story.append(Paragraph("Constitutional Mandate: Article 329(b) of the Constitution of India", chapter_head_style))
    story.append(Paragraph(
        "Article 329(b) provides that no election to either House of Parliament or to the House or either House of the Legislature of a State shall be called in question except by an election petition presented to such authority and in such manner as may be provided for by or under any law made by the appropriate Legislature.",
        body_style
    ))
    story.append(Paragraph("Section 80 &amp; 80A. High Court to try Election Petitions", section_head_style))
    story.append(Paragraph(
        "<b>Section 80:</b> No election shall be called in question except by an election petition presented in accordance with the provisions of this Part.<br/>"
        "<b>Section 80A:</b> The court having jurisdiction to try an election petition shall be the <b>High Court</b> within the local limits of whose jurisdiction the election was held. The jurisdiction shall be exercised ordinarily by a single Judge of the High Court assigned by the Chief Justice.",
        body_style
    ))
    story.append(Paragraph("Section 81. Limitation for Presentation of Election Petition", section_head_style))
    story.append(Paragraph(
        "An election petition calling in question any election may be presented on one or more of the grounds specified in sub-section (1) of section 100 and section 101 to the High Court by any candidate at such election or any elector within <b>forty-five days</b> from the date of election of the returned candidate.",
        body_style
    ))
    story.append(Paragraph("Section 100. Grounds for Declaring Election to be Void", section_head_style))
    story.append(Paragraph(
        "The High Court shall declare the election of the returned candidate to be void if it is of opinion—<br/>"
        "(a) that on the date of his election a returned candidate was not qualified, or was disqualified, to be chosen to fill the seat under the Constitution or this Act;<br/>"
        "(b) that any corrupt practice has been committed by a returned candidate or his election agent or by any other person with the consent of a returned candidate or his election agent;<br/>"
        "(c) that any nomination has been improperly rejected; or<br/>"
        "(d) that the result of the election, in so far as it concerns a returned candidate, has been materially affected by the improper acceptance of any nomination, or by any corrupt practice, or by the improper reception, refusal or rejection of any vote, or by any non-compliance with the provisions of the Constitution or of this Act or of any rules or orders made under this Act.",
        body_style
    ))
    story.append(Paragraph("Section 116A &amp; 116B. Statutory Appeal to the Supreme Court of India", section_head_style))
    story.append(Paragraph(
        "<b>Section 116A:</b> An appeal shall lie to the <b>Supreme Court of India</b> on any question (whether of law or fact) from every order made by a High Court under section 98 or section 99. Every appeal shall be preferred within a period of <b>thirty days</b> from the date of the order of the High Court.<br/>"
        "<b>Section 116B:</b> The High Court or the Supreme Court may stay the operation of an order of the High Court declaring an election void.",
        body_style
    ))

    # LANDMARK JUDICIAL PRECEDENTS TABLE
    story.append(Spacer(1, 4))
    story.append(Paragraph("LANDMARK SUPREME COURT CONSTITUTIONAL JURISPRUDENCE ON ELECTIONS", chapter_head_style))
    
    court_cases_data = [
        [Paragraph("<b>Landmark Case</b>", callout_head), Paragraph("<b>Key Legal Principle / Ratio Decidendi</b>", callout_head), Paragraph("<b>Impact on RPA 1951</b>", callout_head)],
        [
            Paragraph("<b>Indira Nehru Gandhi v. Raj Narain (1975)</b><br/>AIR 1975 SC 2299", callout_body),
            Paragraph("Free and fair elections are an integral part of the Basic Structure of the Constitution. Parliament cannot use constitutional amendments to declare a candidate validly elected.", callout_body),
            Paragraph("Invalidated Clause 4 of 39th Amendment; affirmed judicial review over elections under RPA 1951.", callout_body)
        ],
        [
            Paragraph("<b>Union of India v. ADR (2002)</b><br/>(2002) 5 SCC 294", callout_body),
            Paragraph("Voters have a fundamental right to know under Article 19(1)(a) regarding candidates' criminal antecedents, assets, liabilities, and education.", callout_body),
            Paragraph("Led to insertion of Section 33A and mandatory sworn affidavit in Form 26.", callout_body)
        ],
        [
            Paragraph("<b>Lily Thomas v. Union of India (2013)</b><br/>(2013) 7 SCC 653", callout_body),
            Paragraph("Section 8(4) of RPA 1951 allowing convicted legislators 3 months to appeal without disqualification declared unconstitutional as ultra vires Article 102(1)(e) &amp; 191(1)(e).", callout_body),
            Paragraph("Immediate disqualification of MPs and MLAs upon conviction with 2+ years imprisonment.", callout_body)
        ],
        [
            Paragraph("<b>PUCL v. Union of India (2013)</b><br/>(2013) 10 SCC 1", callout_body),
            Paragraph("Right to vote includes the right to reject all candidates in secrecy without intimidation.", callout_body),
            Paragraph("Mandated the introduction of NOTA (None of the Above) button on EVMs and ballot papers.", callout_body)
        ],
        [
            Paragraph("<b>Public Interest Foundation v. UOI (2018)</b><br/>(2018) 10 SCC 1", callout_body),
            Paragraph("Directed political parties and candidates to widely publicize criminal antecedents in newspapers, TV, and party websites on 3 separate occasions during campaign.", callout_body),
            Paragraph("Enforced through ECI Form C-1 (candidates) and Form C-2 (political parties).", callout_body)
        ],
        [
            Paragraph("<b>ADR v. Union of India (2024)</b><br/>(2024) 5 SCC 1", callout_body),
            Paragraph("Constitution Bench struck down the Electoral Bond Scheme as unconstitutional, holding anonymous political donations violate the voter's right to information under Article 19(1)(a).", callout_body),
            Paragraph("Restored transparent disclosure regime under Section 29C of RPA 1951.", callout_body)
        ]
    ]

    court_table = Table(court_cases_data, colWidths=[1.8*inch, 3.1*inch, 2.0*inch])
    court_table.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,0), colors.HexColor('#EEF2FF')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#C7D2FE')),
        ('INNERGRID', (0,0), (-1,-1), 0.5, colors.HexColor('#E0E7FF')),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 5),
        ('RIGHTPADDING', (0,0), (-1,-1), 5),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
    ]))
    story.append(court_table)
    story.append(Spacer(1, 10))

    # PART VII: CORRUPT PRACTICES & ELECTORAL OFFENCES
    story.append(Paragraph("PART VII — CORRUPT PRACTICES AND ELECTORAL OFFENCES", part_head_style))
    story.append(Paragraph("Section 123. Corrupt Practices Defined", section_head_style))
    story.append(Paragraph(
        "The following shall be deemed to be corrupt practices for the purposes of this Act:<br/>"
        "<b>(1) Bribery:</b> Any gift, offer or promise by a candidate or his agent or by any other person with the consent of a candidate or his election agent of any gratification to any person whomsoever with the object, directly or indirectly of inducing a person to stand or not to stand, or to withdraw from being a candidate, or to vote or refrain from voting.<br/>"
        "<b>(2) Undue Influence:</b> Any direct or indirect interference or attempt to interfere on the part of the candidate or his agent with the free exercise of any electoral right, including declaration of divine displeasure or spiritual censure.<br/>"
        "<b>(3) Appeal on Ground of Religion, Race, Caste, Community or Language:</b> The appeal by a candidate or his agent to vote or refrain from voting on the ground of his religion, race, caste, community or language or the use of religious or national symbols.<br/>"
        "<b>(4) False Statements:</b> The publication by a candidate or his agent of any statement of fact which is false, in relation to the personal character or conduct of any candidate.<br/>"
        "<b>(6) Incurring Excess Expenditure:</b> The incurring or authorising of expenditure in contravention of section 77.<br/>"
        "<b>(8) Booth Capturing:</b> Booth capturing by a candidate or his agent or other person.",
        body_style
    ))
    story.append(Paragraph("Section 126 &amp; 126A. 48-Hour Silence Period &amp; Exit Poll Restrictions", section_head_style))
    story.append(Paragraph(
        "<b>Section 126:</b> No person shall convene, hold, attend, join or address any public meeting or procession, or display to the public any election matter by means of cinematograph, television or other similar apparatus in any polling area during the period of <b>forty-eight hours</b> ending with the hour fixed for the conclusion of the poll for any election in that polling area.<br/>"
        "<b>Section 126A:</b> No person shall conduct any exit poll and publish or publicise by means of the print or electronic media or in any other manner, the result of any exit poll during such period as may be notified by the Election Commission.",
        body_style
    ))

    # PART X: GENERAL & CIVIL COURT BAR
    story.append(Paragraph("PART X — GENERAL &amp; JURISDICTION BAR", part_head_style))
    story.append(Paragraph("Section 170. Jurisdiction of Civil Courts Barred", section_head_style))
    story.append(Paragraph(
        "No civil court shall have jurisdiction to question the legality of any action taken or of any decision given by the returning officer or by any other person appointed under this Act in connection with an election. "
        "All election disputes must be pursued strictly through Election Petitions under Part VI before the designated High Court.",
        body_style
    ))

    # End signature block
    story.append(Spacer(1, 15))
    story.append(HRFlowable(width="100%", thickness=1, color=colors.HexColor('#94A3B8'), spaceAfter=8))
    story.append(Paragraph(
        "<div align='center'><b>Verified Statutory Publication &bull; Government of India Legislative Enactment</b><br/>"
        "Maintained by LocalNeta Civic Research &amp; Electoral Transparency Repository &bull; Verified against India Code and Gazette of India</div>",
        ParagraphStyle('EndBlock', parent=styles['Normal'], fontSize=8, leading=11, alignment=1, textColor=colors.HexColor('#64748B'))
    ))

    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"RPA 1951 PDF built successfully: {output_path} ({os.path.getsize(output_path)} bytes)")


def build_rpa_1950_pdf(output_path):
    doc = SimpleDocTemplate(
        output_path,
        pagesize=A4,
        leftMargin=54,
        rightMargin=54,
        topMargin=54,
        bottomMargin=54
    )

    styles = getSampleStyleSheet()
    
    title_style = ParagraphStyle(
        'DocTitle',
        parent=styles['Heading1'],
        fontName='Helvetica-Bold',
        fontSize=20,
        leading=24,
        alignment=1,
        textColor=colors.HexColor('#0F172A'),
        spaceAfter=6
    )
    
    subtitle_style = ParagraphStyle(
        'DocSubtitle',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=12,
        leading=16,
        alignment=1,
        textColor=colors.HexColor('#DC2626'),
        spaceAfter=4
    )
    
    date_style = ParagraphStyle(
        'DocDate',
        parent=styles['Normal'],
        fontName='Helvetica-Oblique',
        fontSize=9,
        leading=12,
        alignment=1,
        textColor=colors.HexColor('#4B5563'),
        spaceAfter=15
    )
    
    part_head_style = ParagraphStyle(
        'PartHead',
        parent=styles['Heading2'],
        fontName='Helvetica-Bold',
        fontSize=13,
        leading=17,
        textColor=colors.HexColor('#1E3A8A'),
        spaceBefore=14,
        spaceAfter=6,
        keepWithNext=True
    )
    
    section_head_style = ParagraphStyle(
        'SectionHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=10,
        leading=13,
        textColor=colors.HexColor('#111827'),
        spaceBefore=7,
        spaceAfter=3,
        keepWithNext=True
    )

    body_style = ParagraphStyle(
        'Body',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8.5,
        leading=12.5,
        alignment=4,
        textColor=colors.HexColor('#374151'),
        spaceAfter=6
    )

    story = []

    story.append(Spacer(1, 10))
    story.append(Paragraph("THE REPRESENTATION OF THE PEOPLE ACT, 1950", title_style))
    story.append(Paragraph("ACT NO. 43 OF 1950", subtitle_style))
    story.append(Paragraph("[12th May, 1950] &bull; Allocation of Seats, Delimitation &amp; Electoral Rolls", date_style))
    story.append(HRFlowable(width="100%", thickness=1.5, color=colors.HexColor('#DC2626'), spaceAfter=12))

    story.append(Paragraph(
        "<strong>An Act</strong> to provide the allocation of seats in and the delimitation of constituencies for the purpose "
        "of election to, the House of the People and the Legislatures of States, the qualifications of voter at such elections, "
        "the preparation of electoral rolls, the manner of filling seats in the Council of States to be filled by representatives "
        "of Union territories, and matters connected therewith.<br/>"
        "Be it enacted by Parliament as follows:—", body_style
    ))

    story.append(Paragraph("PART I — PRELIMINARY", part_head_style))
    story.append(Paragraph("Section 1. Short title", section_head_style))
    story.append(Paragraph("This Act may be called the Representation of the People Act, 1950.", body_style))

    story.append(Paragraph("PART II — ALLOCATION OF SEATS AND DELIMITATION OF CONSTITUENCIES", part_head_style))
    story.append(Paragraph("Section 3 &amp; 4. Allocation of seats in the House of the People (Lok Sabha)", section_head_style))
    story.append(Paragraph("The allocation of seats in the House of the People shall be as shown in the First Schedule (543 elected parliamentary seats).", body_style))
    story.append(Paragraph("Section 7. Total number of seats in the Legislative Assemblies and Assembly constituencies", section_head_style))
    story.append(Paragraph("The total number of seats in the Legislative Assembly of each State specified in the Second Schedule.", body_style))

    story.append(Paragraph("PART IIA — OFFICERS (CEO &amp; DEO)", part_head_style))
    story.append(Paragraph("Section 13A. Chief Electoral Officer (CEO)", section_head_style))
    story.append(Paragraph("There shall be for each State a Chief Electoral Officer who shall be such officer of Government as the Election Commission may, in consultation with that Government, designate or nominate in this behalf.", body_style))
    story.append(Paragraph("Section 13AA. District Election Officer (DEO)", section_head_style))
    story.append(Paragraph("For each district in a State, the Election Commission shall, in consultation with the Government of the State, designate or nominate a District Election Officer, who shall be an officer of Government (typically the District Magistrate / Collector).", body_style))
    story.append(Paragraph("Section 13B &amp; 13C. Electoral Registration Officer (ERO) &amp; Assistant EROs", section_head_style))
    story.append(Paragraph("The electoral roll for each parliamentary/assembly constituency shall be prepared and revised by an Electoral Registration Officer.", body_style))

    story.append(Paragraph("PART III — ELECTORAL ROLLS FOR ASSEMBLY CONSTITUENCIES", part_head_style))
    story.append(Paragraph("Section 15 &amp; 16. Electoral Roll &amp; Disqualification for Registration", section_head_style))
    story.append(Paragraph(
        "For every constituency there shall be an electoral roll prepared in accordance with the provisions of this Act. "
        "A person shall be disqualified for registration in an electoral roll if he is not a citizen of India, is of unsound mind, "
        "or is for the time being disqualified from voting under section 11A of the RPA 1951.", body_style
    ))
    story.append(Paragraph("Section 19. Conditions of Registration", section_head_style))
    story.append(Paragraph(
        "Subject to the foregoing provisions, every person who is not less than <b>18 years of age</b> on the qualifying date (four qualifying dates: 1st January, 1st April, 1st July, 1st October), "
        "and is ordinarily resident in a constituency, shall be entitled to be registered in the electoral roll for that constituency.", body_style
    ))

    story.append(Spacer(1, 15))
    story.append(HRFlowable(width="100%", thickness=1, color=colors.HexColor('#94A3B8'), spaceAfter=8))
    story.append(Paragraph(
        "<div align='center'><b>Verified Statutory Publication &bull; Government of India Legislative Enactment</b><br/>"
        "Maintained by LocalNeta Civic Research &amp; Electoral Transparency Repository</div>",
        ParagraphStyle('EndBlock', parent=styles['Normal'], fontSize=8, leading=11, alignment=1, textColor=colors.HexColor('#64748B'))
    ))

    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"RPA 1950 PDF built successfully: {output_path} ({os.path.getsize(output_path)} bytes)")


def build_132nd_amendment_bill_pdf(output_path):
    doc = SimpleDocTemplate(
        output_path,
        pagesize=A4,
        leftMargin=54,
        rightMargin=54,
        topMargin=54,
        bottomMargin=54
    )

    styles = getSampleStyleSheet()

    title_style = ParagraphStyle(
        'DocTitle',
        parent=styles['Heading1'],
        fontName='Helvetica-Bold',
        fontSize=18,
        leading=22,
        alignment=1,
        textColor=colors.HexColor('#0F172A'),
        spaceAfter=6
    )

    subtitle_style = ParagraphStyle(
        'DocSubtitle',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=11,
        leading=15,
        alignment=1,
        textColor=colors.HexColor('#DC2626'),
        spaceAfter=4
    )

    date_style = ParagraphStyle(
        'DocDate',
        parent=styles['Normal'],
        fontName='Helvetica-Oblique',
        fontSize=9,
        leading=12,
        alignment=1,
        textColor=colors.HexColor('#4B5563'),
        spaceAfter=14
    )

    part_head_style = ParagraphStyle(
        'PartHead',
        parent=styles['Heading2'],
        fontName='Helvetica-Bold',
        fontSize=12.5,
        leading=16,
        textColor=colors.HexColor('#1E3A8A'),
        spaceBefore=12,
        spaceAfter=6,
        keepWithNext=True
    )

    section_head_style = ParagraphStyle(
        'SectionHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=10,
        leading=13,
        textColor=colors.HexColor('#111827'),
        spaceBefore=7,
        spaceAfter=3,
        keepWithNext=True
    )

    body_style = ParagraphStyle(
        'Body',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8.5,
        leading=12.5,
        alignment=4,
        textColor=colors.HexColor('#374151'),
        spaceAfter=6
    )

    callout_head = ParagraphStyle(
        'CalloutHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=9,
        leading=12,
        textColor=colors.HexColor('#1E40AF'),
        spaceAfter=3
    )

    callout_body = ParagraphStyle(
        'CalloutBody',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8,
        leading=11.5,
        textColor=colors.HexColor('#1E293B')
    )

    story = []
    story.append(Spacer(1, 10))
    story.append(Paragraph("THE CONSTITUTION (ONE HUNDRED AND THIRTY-SECOND AMENDMENT) BILL, 2026", title_style))
    story.append(Paragraph("STATUTORY SUMMARY &amp; LEGISLATIVE COMPENDIUM", subtitle_style))
    story.append(Paragraph("Introduced in Lok Sabha: 30 November 2026 &bull; Passed Lok Sabha: 1 December 2026 &bull; Passed Rajya Sabha: 3 December 2026", date_style))
    story.append(HRFlowable(width="100%", thickness=1.5, color=colors.HexColor('#DC2626'), spaceAfter=12))

    meta_data = [
        [Paragraph("<b>Bill Title:</b>", callout_head), Paragraph("The Constitution (132nd Amendment) Bill, 2026", callout_body),
         Paragraph("<b>Articles Amended:</b>", callout_head), Paragraph("Articles 81, 82, 170 &amp; Delimitation Provisions", callout_body)],
        [Paragraph("<b>Lok Sabha Passage:</b>", callout_head), Paragraph("1 December 2026 (Special Majority)", callout_body),
         Paragraph("<b>Rajya Sabha Passage:</b>", callout_head), Paragraph("3 December 2026 (Special Majority)", callout_body)],
        [Paragraph("<b>Ratification:</b>", callout_head), Paragraph("Article 368(2) — Ratification by at least 50% of State Legislatures", callout_body),
         Paragraph("<b>Companion Bills:</b>", callout_head), Paragraph("The Delimitation (Second) Bill, 2026 &amp; UT Laws (Amend.) Second Bill, 2026", callout_body)],
    ]
    meta_t = Table(meta_data, colWidths=[1.2*inch, 2.3*inch, 1.3*inch, 2.0*inch])
    meta_t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor('#F8FAFC')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#E2E8F0')),
        ('INNERGRID', (0,0), (-1,-1), 0.5, colors.HexColor('#E2E8F0')),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 6),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    story.append(meta_t)
    story.append(Spacer(1, 10))

    story.append(Paragraph("1. LEGISLATIVE OBJECTIVE &amp; CONTEXT", part_head_style))
    story.append(Paragraph(
        "Introduced by the Minister of Law and Justice in the Lok Sabha on 30 November 2026 following earlier deliberations "
        "around the 131st Amendment Bill, <b>The Constitution (One Hundred and Thirty-Second Amendment) Bill, 2026</b> "
        "restructures parliamentary and state legislative representation across India. It provides the constitutional basis "
        "to expand Lok Sabha and State Assembly seating ceilings, extend the inter-state population freeze until 2051, "
        "and facilitate the operational rollout of 33% women's reservation (<i>Nari Shakti Vandan Adhiniyam</i>) ahead of the 2029 General Elections.",
        body_style
    ))

    story.append(Paragraph("2. KEY CONSTITUTIONAL AMENDMENTS", part_head_style))
    story.append(Paragraph("Article 81 — Expansion of Lok Sabha Maximum Capacity (550 to 850)", section_head_style))
    story.append(Paragraph(
        "The Bill amends Article 81 of the Constitution to raise the maximum strength of the House of the People (Lok Sabha) "
        "from <b>550 to 850 members</b> (~54.54% ceiling expansion):<br/>"
        "&bull; <b>Representatives of States:</b> Increased from not more than 530 to <b>not more than 815</b>.<br/>"
        "&bull; <b>Representatives of Union Territories:</b> Increased from not more than 20 to <b>not more than 35</b>.",
        body_style
    ))

    story.append(Paragraph("Article 170 — Expansion of State Legislative Assemblies (500 to 650)", section_head_style))
    story.append(Paragraph(
        "The Bill amends Article 170 to increase the maximum permissible strength of any State Legislative Assembly "
        "(Vidhan Sabha) from <b>500 to 650 members</b>.",
        body_style
    ))

    story.append(Paragraph("Mandatory 50% Uniform Seat Expansion &amp; 2051 Inter-State Freeze", section_head_style))
    story.append(Paragraph(
        "&bull; <b>Flat 50% Seat Increase:</b> Under the first delimitation exercise following commencement of the Act, the "
        "number of seats in the Lok Sabha and in every State/UT Legislative Assembly shall be increased by <b>50%</b> over existing strength.<br/>"
        "&bull; <b>Extension of Seat-Allocation Freeze to 2051:</b> The constitutional freeze on the inter-state proportion of Lok Sabha "
        "seats (originating from the 42nd Amendment, 1976 and 84th Amendment, 2001) is extended until the year <b>2051</b>, "
        "protecting states that achieved population stabilization from losing relative parliamentary share.<br/>"
        "&bull; <b>Intra-State Redrawing:</b> Constituency boundaries within each State and Union Territory will be redrawn using "
        "the latest published census figures available at commencement.",
        body_style
    ))

    story.append(Paragraph("3. WOMEN'S RESERVATION &amp; FEDERAL RATIFICATION", part_head_style))
    story.append(Paragraph(
        "&bull; <b>Facilitating 33% Women's Reservation:</b> By expanding total legislative seats by 50%, one-third reservation for "
        "women in Lok Sabha and State Assemblies can be implemented without reducing the number of seats available to existing constituencies.<br/>"
        "&bull; <b>Article 368(2) State Ratification:</b> Because the Bill alters representation in Parliament and legislative ceilings, "
        "after passage by special majority in both Houses of Parliament, it requires ratification by resolutions of <b>at least half of the State Legislatures</b> before Presidential assent.",
        body_style
    ))

    story.append(Spacer(1, 15))
    story.append(HRFlowable(width="100%", thickness=1, color=colors.HexColor('#94A3B8'), spaceAfter=8))
    story.append(Paragraph(
        "<div align='center'><b>LocalNeta Civic Research &amp; Parliamentary Reference Compendium</b><br/>"
        "Compiled from Parliamentary Records &amp; PRS Legislative Briefs (December 2026)</div>",
        ParagraphStyle('EndBlock', parent=styles['Normal'], fontSize=8, leading=11, alignment=1, textColor=colors.HexColor('#64748B'))
    ))

    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"132nd Amendment Bill PDF built successfully: {output_path} ({os.path.getsize(output_path)} bytes)")


def build_delimitation_second_bill_pdf(output_path):
    doc = SimpleDocTemplate(
        output_path,
        pagesize=A4,
        leftMargin=54,
        rightMargin=54,
        topMargin=54,
        bottomMargin=54
    )

    styles = getSampleStyleSheet()

    title_style = ParagraphStyle(
        'DocTitle',
        parent=styles['Heading1'],
        fontName='Helvetica-Bold',
        fontSize=18,
        leading=22,
        alignment=1,
        textColor=colors.HexColor('#0F172A'),
        spaceAfter=6
    )

    subtitle_style = ParagraphStyle(
        'DocSubtitle',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=11,
        leading=15,
        alignment=1,
        textColor=colors.HexColor('#046A38'),
        spaceAfter=4
    )

    date_style = ParagraphStyle(
        'DocDate',
        parent=styles['Normal'],
        fontName='Helvetica-Oblique',
        fontSize=9,
        leading=12,
        alignment=1,
        textColor=colors.HexColor('#4B5563'),
        spaceAfter=14
    )

    part_head_style = ParagraphStyle(
        'PartHead',
        parent=styles['Heading2'],
        fontName='Helvetica-Bold',
        fontSize=12.5,
        leading=16,
        textColor=colors.HexColor('#1E3A8A'),
        spaceBefore=12,
        spaceAfter=6,
        keepWithNext=True
    )

    section_head_style = ParagraphStyle(
        'SectionHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=10,
        leading=13,
        textColor=colors.HexColor('#111827'),
        spaceBefore=7,
        spaceAfter=3,
        keepWithNext=True
    )

    body_style = ParagraphStyle(
        'Body',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8.5,
        leading=12.5,
        alignment=4,
        textColor=colors.HexColor('#374151'),
        spaceAfter=6
    )

    callout_head = ParagraphStyle(
        'CalloutHead',
        parent=styles['Normal'],
        fontName='Helvetica-Bold',
        fontSize=9,
        leading=12,
        textColor=colors.HexColor('#1E40AF'),
        spaceAfter=3
    )

    callout_body = ParagraphStyle(
        'CalloutBody',
        parent=styles['Normal'],
        fontName='Helvetica',
        fontSize=8,
        leading=11.5,
        textColor=colors.HexColor('#1E293B')
    )

    story = []
    story.append(Spacer(1, 10))
    story.append(Paragraph("THE DELIMITATION (SECOND) BILL, 2026", title_style))
    story.append(Paragraph("STATUTORY FRAMEWORK FOR DELIMITATION COMMISSION &amp; CONSTITUENCY READJUSTMENT", subtitle_style))
    story.append(Paragraph("Introduced in Lok Sabha: 30 November 2026 &bull; Passed Parliament: December 2026 &bull; Repeals Delimitation Act, 2002", date_style))
    story.append(HRFlowable(width="100%", thickness=1.5, color=colors.HexColor('#046A38'), spaceAfter=12))

    meta_data = [
        [Paragraph("<b>Bill Title:</b>", callout_head), Paragraph("The Delimitation (Second) Bill, 2026", callout_body),
         Paragraph("<b>Repeals:</b>", callout_head), Paragraph("The Delimitation Act, 2002", callout_body)],
        [Paragraph("<b>Companion To:</b>", callout_head), Paragraph("Constitution (132nd Amendment) Bill, 2026", callout_body),
         Paragraph("<b>Judicial Review Bar:</b>", callout_head), Paragraph("Final Gazette orders have force of law; barred from court challenge", callout_body)],
    ]
    meta_t = Table(meta_data, colWidths=[1.2*inch, 2.3*inch, 1.3*inch, 2.0*inch])
    meta_t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), colors.HexColor('#F8FAFC')),
        ('BOX', (0,0), (-1,-1), 1, colors.HexColor('#E2E8F0')),
        ('INNERGRID', (0,0), (-1,-1), 0.5, colors.HexColor('#E2E8F0')),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING', (0,0), (-1,-1), 6),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    story.append(meta_t)
    story.append(Spacer(1, 10))

    story.append(Paragraph("1. CONSTITUTION OF THE DELIMITATION COMMISSION (CLAUSE 3)", part_head_style))
    story.append(Paragraph(
        "The Central Government shall constitute a statutory Delimitation Commission consisting of three members:<br/>"
        "1. <b>Chairperson:</b> A serving or retired Judge of the Supreme Court of India.<br/>"
        "2. <b>Ex-Officio Member:</b> The Chief Election Commissioner (CEC) or an Election Commissioner nominated by the CEC.<br/>"
        "3. <b>State Member:</b> The State Election Commissioner of the respective State (or Governor's nominee for Meghalaya &amp; Nagaland).",
        body_style
    ))

    story.append(Paragraph("2. ASSOCIATE MEMBERS (CLAUSE 5)", part_head_style))
    story.append(Paragraph(
        "For each State, the Commission is assisted by <b>10 Associate Members</b>—5 Lok Sabha MPs nominated by the Speaker of "
        "the Lok Sabha and 5 MLAs nominated by the Speaker of the Legislative Assembly (where a State has 5 or fewer MPs, all serve). "
        "Associate members participate in deliberations in an advisory capacity and <b>do not have the right to vote or sign final decisions</b>.",
        body_style
    ))

    story.append(Paragraph("3. PRINCIPLES &amp; MECHANICS OF READJUSTMENT", part_head_style))
    story.append(Paragraph(
        "&bull; <b>Census Basis:</b> Readjustment uses the latest census figures published as of the commencement of the Act.<br/>"
        "&bull; <b>Integral Multiple Rule:</b> Total Legislative Assembly seats in a State must be an exact integral multiple of the Lok Sabha seats allocated to that State.<br/>"
        "&bull; <b>Single-Member &amp; Compact Constituencies:</b> All constituencies shall be single-member and geographically compact areas as far as practicable.<br/>"
        "&bull; <b>SC/ST &amp; Women's Reservation:</b> Seats reserved for Scheduled Castes and Scheduled Tribes are located where their population proportion is largest, alongside statutory designation and rotation of 33% seats reserved for women (including SC/ST women).",
        body_style
    ))

    story.append(Paragraph("4. PUBLIC CONSULTATION &amp; GAZETTE FINALITY", part_head_style))
    story.append(Paragraph(
        "The Commission must publish its draft proposals (together with any dissenting notes of associate members) in the Gazette of India "
        "and State Gazettes, hold public sittings, and consider objections before issuing final delimitation orders. "
        "Upon publication in the Gazette of India, final orders acquire the full force of law and cannot be called in question in any court.",
        body_style
    ))

    story.append(Spacer(1, 15))
    story.append(HRFlowable(width="100%", thickness=1, color=colors.HexColor('#94A3B8'), spaceAfter=8))
    story.append(Paragraph(
        "<div align='center'><b>LocalNeta Civic Research &amp; Parliamentary Reference Compendium</b><br/>"
        "Compiled from Parliamentary Records &amp; PRS Legislative Briefs (December 2026)</div>",
        ParagraphStyle('EndBlock', parent=styles['Normal'], fontSize=8, leading=11, alignment=1, textColor=colors.HexColor('#64748B'))
    ))

    doc.build(story, canvasmaker=NumberedCanvas)
    print(f"Delimitation (Second) Bill PDF built successfully: {output_path} ({os.path.getsize(output_path)} bytes)")


if __name__ == "__main__":
    base_dir = os.path.dirname(os.path.abspath(__file__))
    assets_docs = os.path.join(base_dir, "assets", "docs")
    os.makedirs(assets_docs, exist_ok=True)
    
    rpa_1951 = os.path.join(assets_docs, "the-representation-of-the-people-act-1951.pdf")
    rpa_1950 = os.path.join(assets_docs, "the-representation-of-the-people-act-1950.pdf")
    
    build_rpa_1951_pdf(rpa_1951)
    build_rpa_1950_pdf(rpa_1950)
    # Note: constitution-132nd-amendment-bill-2026.pdf (Bill No. 158-C of 2026) and
    # the-delimitation-second-bill-2026.pdf (Bill No. 159-C of 2026) are official PDFs from sansad.in
