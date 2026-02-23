<?php ?><!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>리플레이 이벤트 랜딩 + 단독 예약 페이지를 만들어보세요</title>
  <meta name="description" content="웨딩 쇼케이스/상담회/드레스&메이크업 프로모션… 예약 전환율을 끌어올리는 이벤트 랜딩 + 단독 예약 페이지 제작. 비회원 예약, 달력/타임슬롯, 마감 시각화, 예약번호 복사까지.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="ko_KR">
  <meta property="og:title" content="이벤트 랜딩 + 단독 예약 페이지를 만들어보세요">
  <meta property="og:description" content="예약 전환율이 떨어지는 이유는 ‘복잡함’입니다. 비회원 예약 + 달력/타임슬롯 + 마감 시각화로 이탈을 줄이세요.">
  <link rel="stylesheet" href="/_assets/common.css">
  <style>
  :root{--font-suit:"SUIT",system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;--bg0:#f8fafc;--bg1:#ffffff;--ink:#0f172a;--muted:rgba(71,85,105,.92);--muted2:rgba(100,116,139,.95);--line:rgba(226,232,240,.95);--brand:#0ea5a2;--brand2:#22c55e;--shadow:0 18px 60px rgba(15,23,42,.10);--shadow2:0 16px 44px rgba(15,23,42,.12);--r:28px;}
  html,body{width:100%;max-width:100%;overflow-x:hidden;}
  body{font-family:var(--font-suit);color:var(--ink);background:radial-gradient(900px 520px at 20% -10%,rgba(34,197,94,.10),transparent 60%),radial-gradient(900px 520px at 80% 0%,rgba(14,165,162,.12),transparent 62%),linear-gradient(180deg,var(--bg0),#fff 70%);}
  *{letter-spacing:-.28px;box-sizing:border-box;}
  a{color:inherit;}
  .wrap{padding:34px 16px;}
  .card{max-width:820px;margin:0 auto;}
  .hero{position:relative;border:1px solid var(--line);border-radius:var(--r);background:linear-gradient(180deg,rgba(255,255,255,.92),rgba(255,255,255,.82));box-shadow:var(--shadow);padding:24px;overflow:hidden;}
  .hero:before{content:"";position:absolute;inset:-2px;pointer-events:none;background:radial-gradient(420px 240px at 20% 0%,rgba(14,165,162,.12),transparent 65%),radial-gradient(420px 240px at 85% 10%,rgba(34,197,94,.10),transparent 70%);opacity:.95;}
  .hero>*{position:relative;}
  .kicker{display:inline-flex;gap:8px;align-items:center;font-size:12px;color:var(--muted2);font-weight:700;background:rgba(248,250,252,.85);border:1px solid rgba(148,163,184,.45);padding:8px 12px;border-radius:999px;}
  .h1{margin-top:14px;font-size:34px;line-height:1.14;font-weight:800;letter-spacing:-.6px;}
  .h1 b{background:#0fa79f;color:#fff;display:block;padding:5px;margin-top:5px}
  .sub{margin-top:12px;color:var(--muted);line-height:1.78;font-weight:550;font-size:15px;max-width:58ch;}
  .sub b{color:rgba(15,23,42,.92);}
  .badges{margin-top:16px;display:flex;flex-wrap:wrap;gap:8px;}
  .badge{border:1px solid rgba(148,163,184,.45);background:rgba(248,250,252,.92);border-radius:999px;padding:8px 12px;font-size:12px;font-weight:750;color:rgba(30,41,59,.92);}
  .cta{margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;}
  .cta a{flex:1;min-width:210px;height:50px;border-radius:16px;}
  .cta .btn{display:flex;align-items:center;justify-content:center;text-decoration:none;font-weight:800;transition:transform .14s ease,box-shadow .14s ease,background .14s ease,border-color .14s ease;}
  .cta .btn:hover{transform:translateY(-1px);box-shadow:0 16px 34px rgba(2,6,23,.12);}
  .btnPrimary{background:linear-gradient(135deg,var(--brand),#12b981);color:#fff;border:1px solid rgba(14,165,162,.25);}
  .cta a.btn:not(.btnPrimary){background:rgba(255,255,255,.92);border:1px solid rgba(148,163,184,.55);color:rgba(15,23,42,.92);}
  .ctaSub{margin-top:12px;color:var(--muted2);font-weight:550;font-size:12.5px;line-height:1.7;}
  .ctaSub strong{color:rgba(15,23,42,.92);}
  .section{margin-top:14px;border:1px solid var(--line);border-radius:var(--r);background:rgba(255,255,255,.78);padding:18px;}
  .secTit{font-weight:850;font-size:14px;margin-bottom:10px;letter-spacing:-.2px;}
  .grid{margin-top:14px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}
  @media(max-width:720px){.grid{grid-template-columns:1fr;}}
  .box{border:1px solid var(--line);border-radius:20px;background:rgba(255,255,255,.94);padding:16px;box-shadow:0 8px 20px rgba(15,23,42,.06);}
  .boxTit{font-weight:850;font-size:14px;}
  .boxTxt{margin-top:6px;color:var(--muted);line-height:1.68;font-weight:550;font-size:13.5px;}
  .list{display:grid;gap:12px;}
  .item{display:flex;gap:10px;align-items:flex-start;}
  .dot{width:24px;height:24px;border-radius:10px;border:1px solid rgba(148,163,184,.45);background:rgba(248,250,252,.92);display:flex;align-items:center;justify-content:center;font-weight:850;font-size:12px;color:rgba(15,23,42,.86);}
  .itTit{font-weight:850;font-size:13.5px;}
  .itTxt{color:var(--muted);font-weight:550;font-size:13.5px;line-height:1.6;margin-top:3px;}
  .events{margin-top:14px;border:1px solid var(--line);border-radius:var(--r);background:rgba(255,255,255,.78);padding:18px;box-shadow:0 10px 26px rgba(15,23,42,.06);}
  .eventsTop{display:flex;align-items:flex-end;justify-content:space-between;gap:10px;margin-bottom:10px;}
  .eventsTit{font-weight:900;font-size:15px;letter-spacing:-.2px;}
  .eventsSub{font-weight:600;font-size:12px;color:var(--muted2);}
  .slider{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;padding-bottom:10px;}
  .slider::-webkit-scrollbar{height:9px;}
  .slider::-webkit-scrollbar-thumb{background:rgba(148,163,184,.40);border-radius:999px;}
  .slide{flex:0 0 86%;scroll-snap-align:start;border:1px solid var(--line);border-radius:24px;background:rgba(255,255,255,.96);overflow:hidden;box-shadow:var(--shadow2);transform:translateZ(0);}
  .slideLink{display:block;text-decoration:none;color:inherit;}
  .slideMedia{position:relative;overflow:hidden;}
  .slideMedia:after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,transparent 45%,rgba(2,6,23,.28));pointer-events:none;}
  .slideMedia img{width:100%;height:320px;object-fit:cover;display:block;transition:transform .22s ease;}
  .slideLink:hover .slideMedia img{transform:scale(1.02);}
  @media(max-width:640px){.slideMedia img{height:250px;}}
  .slideBody{padding:14px 14px 16px;}
  .slideTitle{font-weight:900;font-size:15.5px;letter-spacing:-.25px;line-height:1.35;}
  .slideMeta{margin-top:7px;color:var(--muted);font-weight:600;font-size:12.5px;line-height:1.55;}
  .tag{display:inline-flex;gap:6px;align-items:center;margin-top:12px;border:1px solid rgba(148,163,184,.45);background:rgba(248,250,252,.92);border-radius:999px;padding:7px 10px;font-size:12px;font-weight:850;color:rgba(30,41,59,.92);}
  .footer{margin-top:18px;padding-top:14px;border-top:1px solid rgba(226,232,240,.95);color:var(--muted2);font-weight:550;font-size:12.5px;line-height:1.6;text-align:center;}
  .footer a{color:rgba(15,23,42,.86);font-weight:750;text-decoration:none;border-bottom:1px solid rgba(148,163,184,.45);}
  .footer a:hover{border-bottom-color:rgba(14,165,162,.55);}
  @media(max-width:520px){.wrap{padding:26px 14px;}.hero{padding:20px;}.h1{font-size:30px;}.sub{font-size:14.5px;}}

  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">

      <div class="hero">
        <div class="kicker">리플레이컴퍼니 웨딩 업계 · 대행사 · 쇼케이스 운영팀</div>
        <div class="h1">웨딩업계 특화 <br/><b>이벤트 랜딩 + 단독 예약페이지</b></div>
        <div class="sub">
            쇼케이스/상담회/드레스·메이크업 프로모션/웨딩박람회<br/>
            처럼 일정이 빡빡한 이벤트에 최적화되어 있어요.<br/>
            기획부터 제작단계까지! <br/> <b>웨딩업계전문 대행사 리플레이컴퍼니</b>가 함께합니다.
        </div>
        <div class="badges">
          <div class="badge">📈 전환율 개선</div>
          <div class="badge">🗓️ 예약 흐름 단순화</div>
          <div class="badge">✅ 입금·확정률 상승</div>
          <div class="badge">📞 운영/CS 절감</div>
        </div>


          <div class="cta">
            <a class="btn btnPrimary" href="https://pf.kakao.com/_fUsns" target="_blank" rel="noopener noreferrer">제작 문의하기</a>
            <a class="btn" href="mailto:replaycompany@naver.com">메일로 문의</a>
          </div>
          
        </div>
      </div>
      <div class="card">
      <div class="events">
        <div class="eventsTop">
          <div class="eventsTit">진행중인 행사</div>
        </div>

        <div class="slider" aria-label="진행중인 행사 슬라이드">
          <!-- 1 -->
          <div class="slide">
            <a class="slideLink" href="/direct01/" aria-label="행사 1 상세/예약 페이지로 이동">
              <div class="slideMedia">
                <img src="/direct01/assets/poster_1.jpg" alt="행사 1 포스터">
              </div>
              <div class="slideBody">
                <div class="slideTitle">Secret Jardin 쇼케이스</div>
                <div class="slideMeta">호텔오노마 × 라피네 대전(다이렉트 1지사)<br>2026. 03. 08</div>
                <div class="tag">프로모션 + 단독 예약 페이지</div>
              </div>
            </a>
          </div>

          <!-- 2 -->
          <div class="slide">
            <a class="slideLink" href="https://larastudio.co.kr/75" aria-label="2026청주 라라 웨딩페어 상세/예약 페이지로 이동" target="_blank">
              <div class="slideMedia">
                <img src="https://cdn.imweb.me/thumbnail/20260210/9e91b975dd47b.jpg" alt="2026청주 라라 웨딩페어 포스터">
              </div>
              <div class="slideBody">
                <div class="slideTitle">2026청주 라라 웨딩페어</div>
                <div class="slideMeta">청주 라라스튜디오<br>2026.03.07 ~ 08</div>
                <div class="tag">홈페이지 + 프로모션 + 랜딩페이지</div>
              </div>
            </a>
          </div>

          <!-- 3 -->
          <div class="slide">
            <a class="slideLink" href="http://nabisquare-reservation.kr/" aria-label="나비스퀘어 카든홀 얼리버드 행사 상세/예약 페이지로 이동" target="_blank">
              <div class="slideMedia">
                <img src="/_assets/sample_event_2.jpg" alt="나비스퀘어 카든홀 얼리버드 행사 포스터">
              </div>
              <div class="slideBody">
                <div class="slideTitle">나비스퀘어 가든홀 얼리버드 2026년 11월 12월 Sunday only 예약</div>
                <div class="slideMeta">아산나비스퀘어<br>2026.02.01 ~ 15</div>
                <div class="tag">프로모션 + 단독 예약페이지 </div>
              </div>
            </a>
          </div>
        </div>
      </div>



      </div>

      <div class="footer">
        © 2026. Designed &amp; Developed by <a href="https://www.replay-c.com/" target="_blank" rel="noopener noreferrer">Replay Company</a>
      </div>

    </div>
  </div>
</body>
</html>
