# Bunny Stream for video, with token-signed HLS

Every Cut is a Bunny Stream video, served as HLS from Bunny's CDN with token authentication turned on. The API hands out short-lived signed playlist URLs only after `EpisodeAccess` grants access, so a Locked episode can't be played by guessing its URL. We picked Bunny over Mux and Cloudflare Stream on cost: about 90-second, 9:16 episodes watched in long binges make delivery the main cost, and Bunny's per-GB pricing is the lowest of the three.
