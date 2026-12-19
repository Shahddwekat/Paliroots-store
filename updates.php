<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Updates';
$activeNav = 'updates';
$hideFooter = true;
$bodyClass = 'pr-dark';   // full-screen video feed: no footer
ob_start(); ?>
<style>
        *{box-sizing:border-box;margin:0;padding:0}
        a{text-decoration:none;color:inherit}

        :root{
            --navH: var(--pr-header-h);
            --maxW: 1180px;
            --gap: 56px;

            /* ✅ PALIROOTS palette: black / white / green */
            --green: #1f7a3b;          /* main accent */
            --greenSoft: rgba(31,122,59,.16);
            --border: rgba(255,255,255,.10);
            --textSoft: #cfcfcf;
        }

        /* ✅ KEY FIX: page is 2 rows (navbar + feed). Navbar never overlays video */
        html,body{height:100%}
        body{
            font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
            background:#000;
            color:#fff;
            overflow:hidden;                 /* body doesn't scroll */
            display:grid;
            grid-template-rows: var(--navH) 1fr;  /* navbar row + feed row */
        }

        /* ================= NAVBAR ================= */
        .nav-wrapper{
            grid-row:1;
            z-index:1000;
            background:rgba(0,0,0,.95);
            backdrop-filter:blur(12px);
            border-bottom:1px solid rgba(255,255,255,.08);
        }
        .navbar{
            height:var(--navH);
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:14px 60px;
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:.14em;
        }
        .nav-left,.nav-right{
            display:flex;
            gap:28px;
            align-items:center;
        }
        .nav-center{
            font-weight:700;
            letter-spacing:.28em;
            font-size:14px;
        }
        .nav-link{
            position:relative;
            cursor:pointer;
            transition:.2s ease;
        }
        .nav-link::after{
            content:"";
            position:absolute;
            left:0;
            bottom:-4px;
            width:0;
            height:1px;
            background:#fff;
            transition:width .2s ease;
        }
        .nav-link:hover::after{width:100%}

        .nav-icon-btn{
            position:relative;
            display:flex;
            align-items:center;
            cursor:pointer;
        }
        .nav-icon{width:20px;height:20px}
        .nav-badge{
            position:absolute;
            top:-6px;
            right:-6px;
            background:var(--green);
            color:#fff;
            font-size:9px;
            padding:2px 5px;
            border-radius:10px;
            font-weight:700;
        }

        /* ================= FEED LAYOUT ================= */
        .feed{
            grid-row:2;
            height:100%;
            overflow-y:auto;                 /* feed scrolls, not body */
            scroll-snap-type:y mandatory;
            scroll-behavior:smooth;
            overscroll-behavior:contain;
        }

        /* each reel = full height of feed row */
        .reel{
            position:relative;
            height:100%;
            min-height:100%;
            scroll-snap-align:start;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:0;
        }

        .reel-container{
            width:min(var(--maxW), 100%);
            margin:0 auto;
            padding:24px 28px;
            display:grid;
            grid-template-columns: 1fr 1.2fr;
            gap:var(--gap);
            align-items:center;
        }

        /* ================= LEFT: VIDEO ================= */
        .video-side{
            position:relative;
            width:clamp(320px, 28vw, 420px);
            height:clamp(520px, 82vh, 760px);
            border-radius:18px;
            overflow:hidden;
            background:#111;
            box-shadow:0 20px 60px rgba(0,0,0,.55);
        }
        video{
            width:100%;
            height:100%;
            object-fit:cover;
            display:block;
            cursor:pointer;
            background:#000;
        }
        .video-side::before{
            content:"";
            position:absolute;
            inset:0;
            background:linear-gradient(to top, rgba(0,0,0,.6), rgba(0,0,0,0) 45%);
            z-index:1;
            pointer-events:none;
        }
        .video-controls{
            position:absolute;
            bottom:16px;
            left:16px;
            right:16px;
            z-index:2;
            display:flex;
            align-items:center;
            gap:10px;
        }

        .play-btn{
            width:40px;
            height:40px;
            border-radius:50%;
            background:rgba(255,255,255,.9);
            color:#000;
            border:none;
            display:flex;
            align-items:center;
            justify-content:center;
            cursor:pointer;
            font-size:16px;
            transition:.2s ease;
        }
        .play-btn:hover{background:#fff}

        .volume-btn{
            width:36px;
            height:36px;
            border-radius:50%;
            background:rgba(255,255,255,.12);
            color:#fff;
            border:1px solid rgba(255,255,255,.20);
            display:flex;
            align-items:center;
            justify-content:center;
            cursor:pointer;
            font-size:16px;
            transition:.2s ease;
        }
        .volume-btn:hover{background:rgba(255,255,255,.22)}

        /* ================= RIGHT: CONTENT ================= */
        .content-side{
            height:clamp(520px, 82vh, 760px);
            display:flex;
            flex-direction:column;
            overflow:hidden;
            background:rgba(255,255,255,.03);
            border:1px solid rgba(255,255,255,.08);
            border-radius:18px;
            padding:20px 20px 14px;
        }

        .post-header{
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:16px;
        }
        .avatar{
            width:44px;
            height:44px;
            border-radius:50%;
            background:radial-gradient(circle at 30% 30%, rgba(255,255,255,.25), rgba(255,255,255,.05));
            border:1px solid rgba(255,255,255,.10);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:18px;
            font-weight:700;
        }
        .post-info{flex:1}
        .username{
            font-size:14px;
            font-weight:700;
            margin-bottom:2px;
        }
        .post-time{
            font-size:12px;
            color:#8a8a8a;
        }

        .caption-box{margin-bottom:14px}
        .caption-tag{
            display:inline-block;
            font-size:10px;
            letter-spacing:.2em;
            text-transform:uppercase;
            color:var(--green);
            background:var(--greenSoft);
            border:1px solid rgba(31,122,59,.28);
            padding:4px 10px;
            border-radius:6px;
            margin-bottom:10px;
        }
        .caption-text{
            font-size:15px;
            line-height:1.6;
            color:#e5e5e5;
        }

        .actions{
            display:flex;
            gap:12px;
            margin:8px 0 14px;
        }
        .action-btn{
            display:flex;
            align-items:center;
            gap:8px;
            padding:12px 20px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,.15);
            background:rgba(255,255,255,.05);
            color:#fff;
            cursor:pointer;
            font-size:13px;
            transition:.2s ease;
        }
        .action-btn:hover{
            background:rgba(255,255,255,.1);
            border-color:rgba(255,255,255,.25);
        }
        .action-btn.liked{
            color:var(--green);
            border-color:rgba(31,122,59,.55);
            background:rgba(31,122,59,.14);
        }
        .action-icon{font-size:18px}

        .comments-section{
            flex:1;
            overflow-y:auto;
            padding-right:8px;
            min-height:0;
        }
        .comments-title{
            font-size:12px;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:.12em;
            color:#8a8a8a;
            margin-bottom:16px;
        }
        .comment{margin-bottom:20px}
        .comment-header{
            display:flex;
            gap:10px;
            margin-bottom:6px;
        }
        .comment-avatar{
            width:32px;
            height:32px;
            border-radius:50%;
            background:#222;
            border:1px solid rgba(255,255,255,.08);
            flex-shrink:0;
        }
        .comment-body{flex:1}
        .comment-author{
            font-size:13px;
            font-weight:600;
            margin-bottom:4px;
        }
        .comment-text{
            font-size:13px;
            line-height:1.5;
            color:var(--textSoft);
        }
        .comment-time{
            font-size:11px;
            color:#666;
            margin-top:4px;
        }

        .comments-section::-webkit-scrollbar{width:6px}
        .comments-section::-webkit-scrollbar-track{
            background:rgba(255,255,255,.05);
            border-radius:10px;
        }
        .comments-section::-webkit-scrollbar-thumb{
            background:rgba(255,255,255,.2);
            border-radius:10px;
        }
        .comments-section::-webkit-scrollbar-thumb:hover{
            background:rgba(255,255,255,.3);
        }

        /* ================= MOBILE ================= */
        @media(max-width:968px){
            .navbar{
                padding:12px 26px;
                justify-content:center;
            }
            .nav-left{display:none}

            .reel-container{
                width:100%;
                padding:0;
                grid-template-columns:1fr;
                gap:0;
                height:100%;
            }

            .video-side{
                width:100vw;
                height:100%;
                border-radius:0;
            }

            .content-side{
                position:absolute;
                left:0;right:0;bottom:0;
                height:auto;
                max-height:46vh;
                border-radius:18px 18px 0 0;
                border-left:0;
                border-right:0;
                border-bottom:0;
                background:linear-gradient(to top, rgba(0,0,0,.95), rgba(0,0,0,.6));
                backdrop-filter:blur(12px);
                padding:16px;
            }

            .video-controls{top:16px;bottom:auto}
            .action-btn{padding:10px 14px}
            .scroll-hint{display:none}
            .post-header{margin-bottom:12px}
            .caption-box{margin-bottom:12px}
            .actions{margin-bottom:0}
            .comments-section{display:none}
        }

        .scroll-hint{
            position:fixed;
            bottom:20px;
            right:30px;
            z-index:99;
            font-size:11px;
            color:#666;
            text-align:center;
            letter-spacing:.08em;
            text-transform:uppercase;
            pointer-events:none;
        }
        @media(max-width:968px){
            .scroll-hint{
                bottom:10px;
                right:50%;
                transform:translateX(50%);
            }
        }
    </style>
<?php $extraHead = ob_get_clean();
include __DIR__ . '/includes/header.php';
?>
<main id="main" style="display:contents">
<!-- ================= FEED ================= -->
<div class="feed" id="feed">

    <!-- REEL 1 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/kufiehhvideo.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">2 days ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">For you</span>
                    <div class="caption-text">
                        Made in Palestine.  </div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Sarah_M</div>
                                <div class="comment-text">yessssss!!!! Pali roots is authenticity at its finest</div>
                                <div class="comment-time">1 day ago</div>
                            </div>
                        </div>
                    </div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Ahmad.K</div>
                                <div class="comment-text">Hell yeah</div>
                                <div class="comment-time">1 day ago</div>
                            </div>
                        </div>
                    </div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Layla_H</div>
                                <div class="comment-text">The quality is amazing 💯 Already ordered 3 more for my family</div>
                                <div class="comment-time">12 hours ago</div>
                            </div>
                        </div>
                    </div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Omar.Z</div>
                                <div class="comment-text">Supporting Palestinian artisans ❤️ This is what we need</div>
                                <div class="comment-time">8 hours ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- REEL 2 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/dancevideo.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">5 days ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">Behind the Scenes</span>
                    <div class="caption-text">
                        Moves clean. Fits cleaner. </div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Noor.A</div>
                                <div class="comment-text">This is so beautiful to watch 😍</div>
                                <div class="comment-time">4 days ago</div>
                            </div>
                        </div>
                    </div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Youssef.M</div>
                                <div class="comment-text">Respect to all the artisans 🙏</div>
                                <div class="comment-time">3 days ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- REEL 3 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/outfites.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">1 week ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">Fit Check</span>
                    <div class="caption-text">
                        We pulled up in NYC.</div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Zain.K</div>
                                <div class="comment-text">Need that shirt ASAP 🔥</div>
                                <div class="comment-time">6 days ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- REEL 4 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/kufieh.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">2 weeks ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">Style Guide</span>
                    <div class="caption-text">
Order yours!!                    </div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Rami.H</div>
                                <div class="comment-text">Love this ❤️🇵🇸</div>
                                <div class="comment-time">2 weeks ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- REEL 5 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/limited.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">2 weeks ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">Culture</span>
                    <div class="caption-text">
                        More than fashion. It's identity. It's resistance. It's home. 🇵🇸
                    </div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Ahmad.S</div>
                                <div class="comment-text">This hits different ❤️🇵🇸</div>
                                <div class="comment-time">2 weeks ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- REEL 6 -->
    <section class="reel">
        <div class="reel-container">
            <div class="video-side">
                <video class="reelVideo" loop playsinline preload="metadata">
                    <source src="updates_videos/theseaknows.mp4" type="video/mp4">
                </video>
                <div class="video-controls">
                    <button class="play-btn" type="button">▶</button>
                    <button class="volume-btn" type="button">🔊</button>
                </div>
            </div>

            <div class="content-side">
                <div class="post-header">
                    <div class="avatar">🇵🇸</div>
                    <div class="post-info">
                        <div class="username">@paliroots</div>
                        <div class="post-time">2 weeks ago</div>
                    </div>
                </div>

                <div class="caption-box">
                    <span class="caption-tag">New Collection</span>
                    <div class="caption-text">
                        Our biggest drop yet. Tomorrow, 11 AM EST.                    </div>
                </div>

                <div class="actions">
                    <button class="action-btn like-btn" type="button"><span class="action-icon">♡</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">💬</span></button>
                    <button class="action-btn" type="button"><span class="action-icon">⤴</span></button>
                </div>

                <div class="comments-section">
                    <div class="comments-title">Comments</div>

                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-avatar"></div>
                            <div class="comment-body">
                                <div class="comment-author">Samer.H</div>
                                <div class="comment-text">Can't wait!! ❤️🇵🇸</div>
                                <div class="comment-time">2 weeks ago</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

</div>

<div class="scroll-hint">Scroll ↓</div>
</main>

<?php ob_start(); ?>
<script>
    const feed = document.getElementById("feed");
    const reels = Array.from(document.querySelectorAll(".reel"));
    const videos = Array.from(document.querySelectorAll(".reelVideo"));

    let globalMuted = false;

    function setAllMuted(muted){
        globalMuted = muted;
        videos.forEach(v => v.muted = globalMuted);
        document.querySelectorAll(".volume-btn").forEach(btn => {
            btn.textContent = globalMuted ? "🔇" : "🔊";
        });
    }

    function syncVolumeBtnForReel(reelEl){
        const btn = reelEl.querySelector(".volume-btn");
        if (btn) btn.textContent = globalMuted ? "🔇" : "🔊";
    }

    async function safePlay(video, playBtn){
        // ensure this video matches global sound preference
        video.muted = globalMuted;

        try{
            await video.play();
            if (playBtn) playBtn.textContent = "⏸";
            return true;
        }catch(err){
            // autoplay with sound often fails; fallback to muted autoplay
            if (!globalMuted){
                setAllMuted(true);
                try{
                    await video.play();
                    if (playBtn) playBtn.textContent = "⏸";
                    return true;
                }catch(_){}
            }
            if (playBtn) playBtn.textContent = "▶";
            return false;
        }
    }

    function pauseAllExcept(currentVideo){
        videos.forEach(v => {
            if (v !== currentVideo){
                v.pause();
                const otherBtn = v.closest(".reel")?.querySelector(".play-btn");
                if (otherBtn) otherBtn.textContent = "▶";
            }
        });
    }

    // Autoplay visible reel
    const observer = new IntersectionObserver(async (entries) => {
        for (const entry of entries){
            const reel = entry.target;
            const video = reel.querySelector("video");
            const playBtn = reel.querySelector(".play-btn");

            if (!video) continue;

            if (entry.isIntersecting && entry.intersectionRatio > 0.55){
                pauseAllExcept(video);
                syncVolumeBtnForReel(reel);
                await safePlay(video, playBtn);
            }else{
                video.pause();
                if (playBtn) playBtn.textContent = "▶";
            }
        }
    }, { threshold: [0.55] });

    reels.forEach(r => observer.observe(r));

    // Play/pause button
    document.querySelectorAll(".play-btn").forEach(btn => {
        btn.addEventListener("click", async (e) => {
            e.stopPropagation();
            const reel = btn.closest(".reel");
            const video = btn.closest(".video-side")?.querySelector("video");
            if (!video) return;

            if (video.paused){
                pauseAllExcept(video);
                await safePlay(video, btn);
            }else{
                video.pause();
                btn.textContent = "▶";
            }
        });
    });

    // Click video to play/pause
    videos.forEach(video => {
        video.addEventListener("click", async () => {
            const reel = video.closest(".reel");
            const playBtn = reel?.querySelector(".play-btn");
            if (video.paused){
                pauseAllExcept(video);
                await safePlay(video, playBtn);
            }else{
                video.pause();
                if (playBtn) playBtn.textContent = "▶";
            }
        });
    });

    // ✅ Volume button: toggles GLOBAL mute and applies to all videos
    document.querySelectorAll(".volume-btn").forEach(btn => {
        btn.addEventListener("click", (e) => {
            e.stopPropagation();
            setAllMuted(!globalMuted);
        });
    });

    // Like button
    document.querySelectorAll(".like-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            btn.classList.toggle("liked");
            const icon = btn.querySelector(".action-icon");
            icon.textContent = btn.classList.contains("liked") ? "♥" : "♡";
        });
    });

    // Keyboard navigation (one reel = feed visible height)
    window.addEventListener("keydown", (e) => {
        if (!["ArrowDown", "ArrowUp"].includes(e.key)) return;
        e.preventDefault();

        const reelHeight = feed.clientHeight;
        const currentIndex = Math.round(feed.scrollTop / reelHeight);
        const newIndex = e.key === "ArrowDown" ? currentIndex + 1 : currentIndex - 1;
        const targetIndex = Math.max(0, Math.min(newIndex, reels.length - 1));

        reels[targetIndex].scrollIntoView({ behavior: "smooth" });
    });

    // Autoplay first reel on load (default with sound; fallback handled)
    setTimeout(async () => {
        setAllMuted(false); // default: with sound
        const firstReel = reels[0];
        const firstVideo = videos[0];
        const firstBtn = firstReel?.querySelector(".play-btn");
        if (firstVideo) await safePlay(firstVideo, firstBtn);
    }, 400);
</script>
<?php $afterScripts = ob_get_clean();
include __DIR__ . '/includes/footer.php';
