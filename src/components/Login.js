import React, {useState,useRef,useEffect} from 'react'
import styled from 'styled-components';
import {useHistory} from "react-router-dom";
import {useAuth} from "../other/auth"
import Popup from "./Popup/Popup"
import Cookies from 'js-cookie'

const Container = styled.div`
position:fixed;
width:100%;
height:100%;
top:0;
left:0;
background-color: var(--first-color);
transition: all .5s ease;
overflow-y:auto;
display: flex;
align-items: center;
justify-content: center;
padding: 20px 0;

& > * >input{
    background-color: var(--first-color); 
    color:white;
}
`

const Box = styled.form`
width: 90%;
max-width: 500px;
position: relative;
margin: auto;

& > h2, & > h5{
    color:white;
    text-align: center;
}

& > label{
    color:white;
}
`

const Input = styled.input`
margin-bottom: 1rem;

&:focus{
    color:white;
    border-color: var(--second-color);
    box-shadow: 0 0 0 0.2rem var(--second-color-shadow);
    background-color: var(--first-color);
    transition: all .5s ease;
}
`

const Button = styled.button`
color: #fff;
background-color: var(--second-color);
transition: all .5s ease;
width:100%;
margin-bottom: 1rem;

&:hover, &:focus{
    background-color: #829196;
    color:white;
    border-color: #829196;
    box-shadow: 0 0 0 0.2rem #82919608;
    transition: all .5s ease;
}
`

const ProfileCard = styled.div`
background-color: rgba(255,255,255,0.1);
padding: 1rem;
margin-bottom: 1rem;
border-radius: 0.5rem;
cursor: pointer;
display: flex;
justify-content: space-between;
align-items: center;

&:hover {
    background-color: rgba(255,255,255,0.2);
}
`

const TabContainer = styled.div`
display: flex;
justify-content: center;
margin-bottom: 1rem;
`

const TabButton = styled.button`
background: none;
border: none;
color: ${props => props.active ? 'var(--second-color)' : 'white'};
border-bottom: ${props => props.active ? '2px solid var(--second-color)' : 'none'};
padding: 0.5rem 1rem;
cursor: pointer;
font-size: 1rem;
margin: 0 0.5rem;

&:hover {
    color: var(--second-color);
}
`

const ContactInfo = styled.div`
    margin-top: 1.5rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 1rem;

    .icons {
        display: flex;
        gap: 2rem;
    }
    
    a.icon-link {
        color: #fff;
        text-decoration: none;
        font-size: 1.8rem;
        transition: all 0.3s ease;
        opacity: 0.7;
        
        &:hover {
            color: var(--second-color);
            opacity: 1;
            transform: scale(1.1);
        }
    }

    .credits {
        font-size: 0.85rem;
        color: rgba(255, 255, 255, 0.6);
        text-align: center;
        
        a {
            color: var(--second-color);
            text-decoration: none;
            font-weight: 600;
            transition: opacity 0.3s ease;
            
            &:hover {
                opacity: 0.8;
            }
        }
    }
`

const Login = ({url}) => {
    
    const [dns, setDns] = useState("");
    const [username, setUsername] = useState("");
    const [password, setPassword] = useState("");
    
    const [m3uUrl, setM3uUrl] = useState(""); // New state for M3U URL
    const [loginMode, setLoginMode] = useState("xtream"); // 'xtream' or 'm3u'
    const [saasUsername, setSaasUsername] = useState("");
    const [saasPassword, setSaasPassword] = useState("");

    const [regUsername, setRegUsername] = useState("");
    const [regWhatsapp, setRegWhatsapp] = useState("");
    const [regPassword, setRegPassword] = useState("");

    const [configurePlaylist, setConfigurePlaylist] = useState(false);
    const [configMode, setConfigMode] = useState("m3u"); // 'xtream' or 'm3u' for configuration
    const [configPlaylistUrl, setConfigPlaylistUrl] = useState("");
    const [configDns, setConfigDns] = useState("");
    const [configUsername, setConfigUsername] = useState("");
    const [configPassword, setConfigPassword] = useState("");
    const [saasToken, setSaasToken] = useState("");

    const [showPopup, setShowPopup] = useState(false);
    const [blur, setBlur] = useState();
    const [m3u8, setM3u8] = useState(window.m3u8warning === true  && !Cookies.get("m3u8_play"));
    
    const [profiles, setProfiles] = useState([]);
    const [showProfiles, setShowProfiles] = useState(false);
    const [addingProfile, setAddingProfile] = useState(false);

    const history = useHistory();
    const auth = useAuth();

    useEffect(() => {
        const savedProfiles = localStorage.getItem("iptv_profiles");
        if (savedProfiles) {
            const parsed = JSON.parse(savedProfiles);
            if (parsed.length > 0) {
                setProfiles(parsed);
                setShowProfiles(true);
            } else {
                setAddingProfile(true);
            }
        } else {
            setAddingProfile(true);
        }

        if(auth.isAuth())
            history.push(url||"/")
        // else auth.authLogin(()=>history.push(url||"/")) // Disable auto-login to show profiles
    },[auth,history]);
    
    useEffect(()=>{
        m3u8 ? setBlur({filter:"blur(.3rem)"}) : setBlur({});
    },[m3u8])

    const inputRef = useRef(0)

    const remoteController = (event) => {
        let active = document.activeElement;
        if (event.keyCode === 40 && active.nextSibling) {
            if(active.nextSibling.tagName==="LABEL")
                active = active.nextSibling;
            active.nextSibling.focus();
        } else if (event.keyCode === 38 && active.previousSibling) {
            if(active.previousSibling.tagName==="LABEL")
                active = active.previousSibling;
            active.previousSibling.focus();
        } else if (event.keyCode === 13)
            active.click();
    }

    const login = async (e) =>{
        e.preventDefault();
        setBlur({filter:"blur(.3rem)"})
        
        if (configurePlaylist) {
            await submitPlaylistUpdate();
            return;
        }

        if (loginMode === 'register') {
            await register();
            return;
        }

        if (loginMode === 'saas') {
            await loginWithSaas();
            return;
        }
        
        if (loginMode === 'xtream') {
            auth.signin(dns ,username,password, 
                () => {
                    saveProfile(dns, username, password, 'xtream');
                    history.push("/");
                }
                ,
                (title,description) => {
                    setBlur({filter:"blur(0)"});
                    setShowPopup({title:title,description:description});
                }
            )
        } else {
            // M3U Login Logic (Mock for now as backend doesn't support it yet properly)
            // In a real implementation, we would parse the M3U here or send it to backend
            if(m3uUrl) {
                 // Check if it's a Xtream Codes M3U export URL (contains username/password)
                 // Format: http://host:port/get.php?username=xxx&password=yyy&...
                 const urlObj = new URL(m3uUrl);
                 const params = new URLSearchParams(urlObj.search);
                 const xcUsername = params.get('username');
                 const xcPassword = params.get('password');
                 
                 if (m3uUrl.includes('get.php') && xcUsername && xcPassword) {
                     try {
                         // Extract DNS (Host + Port only if explicitly specified)
                         // Don't add default ports (80/443) as they're implicit
                         let xcDns = `${urlObj.protocol}//${urlObj.hostname}`;
                         
                         // Only add port if it's explicitly in the URL and not a default port
                         if (urlObj.port) {
                             const port = parseInt(urlObj.port);
                             const isDefaultPort = (urlObj.protocol === 'https:' && port === 443) || 
                                                  (urlObj.protocol === 'http:' && port === 80);
                             if (!isDefaultPort) {
                                 xcDns += `:${urlObj.port}`;
                             }
                         }
                         
                         // Ensure DNS ends with / (setDns will add it, but let's be explicit)
                         if (xcDns[xcDns.length - 1] !== '/') {
                             xcDns += '/';
                         }
                         
                         console.log("Extracted Xtream DNS:", xcDns);
                         console.log("Username:", xcUsername);
                         console.log("Original URL:", m3uUrl);
                         
                         // Perform standard Xtream Codes login
                         auth.signin(xcDns, xcUsername, xcPassword,
                            () => {
                                saveProfile(xcDns, xcUsername, xcPassword, 'xtream');
                                history.push("/");
                            },
                            (title, description) => {
                                console.error("Login failed:", title, description);
                                setBlur({filter:"blur(0)"});
                                setShowPopup({title: title, description: description});
                            }
                         );
                         return; // Stop execution here, let the auth callback handle navigation
                     } catch (err) {
                         console.error("Error parsing M3U URL:", err);
                         setBlur({filter:"blur(0)"});
                         setShowPopup({title: "Erro", description: "URL inválida. Verifique o formato da URL M3U."});
                         return;
                     }
                 }

                 // Check if profile already exists to avoid redundant messages if user is just switching back
                 const existing = JSON.parse(localStorage.getItem("iptv_profiles") || "[]");
                 const exists = existing.find(p => p.url === m3uUrl && p.type === 'm3u');
                 
                 saveProfile(null, "M3U Playlist", null, 'm3u', m3uUrl);
                 
                 if (!exists) {
                    setBlur({filter:"blur(0)"});
                    setShowPopup({title: "M3U Saved", description: "M3U Playlist saved to profiles. (Note: Full M3U playback requires backend support)"});
                 } else {
                     // If it exists, just go back to profile list
                     setAddingProfile(false);
                     setShowProfiles(true);
                 }
                 
                 if (!exists) {
                    // Wait for popup to be closed or just change state if we want auto transition (current logic waits for user to close popup)
                    // But to be smoother, let's just reset addingProfile after a small delay or let user close popup.
                    // Actually, the popup onclick closes it. We need to ensure we go back to profiles view.
                    // We can't push history because no auth. 
                 }
            } else {
                setBlur({filter:"blur(0)"});
                setShowPopup({title: "Error", description: "Please enter a valid M3U URL"});
            }
        }
    }

    const register = async () => {
        if (!regUsername || !regWhatsapp || !regPassword) {
            setBlur({filter:"blur(0)"});
            setShowPopup({title: "Campos obrigatórios", description: "Preencha todos os campos."});
            return;
        }

        try {
            // setBlur({filter:"blur(.3rem)"}); // Already blurred in login function wrapper
            const response = await fetch('/api/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    username: regUsername, 
                    whatsapp: regWhatsapp, 
                    password: regPassword 
                })
            });
            
            const data = await response.json();
            
            setBlur({filter:"blur(0)"});
            
            if (data.success) {
                setShowPopup({title: "Sucesso", description: "Conta criada com sucesso! Faça login para continuar."});
                setLoginMode('saas');
                setSaasUsername(regUsername);
                setRegUsername("");
                setRegWhatsapp("");
                setRegPassword("");
            } else {
                setShowPopup({title: "Erro", description: data.error || "Erro ao criar conta."});
            }
        } catch (error) {
             console.error("Register error:", error);
             setBlur({filter:"blur(0)"});
             setShowPopup({title: "Erro de conexão", description: "Não foi possível conectar ao servidor."});
        }
    }

    const loginWithSaas = async () => {
        if (!saasUsername || !saasPassword) {
            setBlur({filter:"blur(0)"});
            setShowPopup({title: "Campos obrigatórios", description: "Informe usuário e senha da sua conta."});
            return;
        }

        try {
            const response = await fetch('/api/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username: saasUsername, password: saasPassword })
            });

            const data = await response.json();

            if (!data.success || !data.user) {
                setBlur({filter:"blur(0)"});
                setShowPopup({title: "Erro ao autenticar", description: data.error || "Credenciais inválidas ou conta inativa."});
                return;
            }

            // Save token for playlist update if needed
            setSaasToken(data.token);

            const credentials = parseXtreamCredentials(
                data.user.playlist_url,
                data.user.playlist_username,
                data.user.playlist_password
            );

            if (!credentials) {
                setBlur({filter:"blur(0)"});
                // Instead of error, switch to configuration mode
                setConfigurePlaylist(true);
                return;
            }

            auth.signin(credentials.dns, credentials.username, credentials.password,
                () => {
                    saveProfile(credentials.dns, credentials.username, credentials.password, 'saas', credentials.originUrl || data.user.playlist_url);
                    history.push("/");
                },
                (title, description) => {
                    setBlur({filter:"blur(0)"});
                    setShowPopup({title, description});
                }
            );
        } catch (error) {
            console.error("SAAS login error:", error);
            setBlur({filter:"blur(0)"});
            setShowPopup({title: "Erro de conexão", description: "Não foi possível conectar ao servidor. Tente novamente."});
        }
    }

    const submitPlaylistUpdate = async () => {
        let payload = {};

        if (configMode === 'm3u') {
            if (!configPlaylistUrl) {
                setBlur({filter:"blur(0)"});
                setShowPopup({title: "Campo obrigatório", description: "Informe a URL da Playlist."});
                return;
            }
            payload = { 
                type: 'm3u',
                playlist_url: configPlaylistUrl 
            };
        } else {
             if (!configDns || !configUsername || !configPassword) {
                setBlur({filter:"blur(0)"});
                setShowPopup({title: "Campos obrigatórios", description: "Informe DNS, Usuário e Senha."});
                return;
            }
            payload = { 
                type: 'xtream',
                dns: configDns,
                username: configUsername,
                password: configPassword
            };
        }

        try {
            const response = await fetch('/api/update_playlist.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${saasToken}`
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (data.success) {
                // Retry login flow with updated playlist
                const credentials = parseXtreamCredentials(
                    data.playlist_url,
                    data.playlist_username,
                    data.playlist_password
                );

                if (!credentials) {
                    setBlur({filter:"blur(0)"});
                    setShowPopup({title: "Erro", description: "Não foi possível extrair credenciais da URL gerada. Tente novamente."});
                    return;
                }

                auth.signin(credentials.dns, credentials.username, credentials.password,
                    () => {
                        saveProfile(credentials.dns, credentials.username, credentials.password, 'saas', credentials.originUrl || data.playlist_url);
                        history.push("/");
                    },
                    (title, description) => {
                        setBlur({filter:"blur(0)"});
                        setShowPopup({title, description});
                    }
                );
            } else {
                setBlur({filter:"blur(0)"});
                setShowPopup({title: "Erro", description: data.error || "Erro ao atualizar playlist."});
            }
        } catch (error) {
            console.error("Update playlist error:", error);
            setBlur({filter:"blur(0)"});
            setShowPopup({title: "Erro de conexão", description: "Não foi possível conectar ao servidor."});
        }
    }

    const saveProfile = (dns, username, password, type = 'xtream', url = null) => {
        const newProfile = { dns: dns || window.dns, username, password, type, url };
        const existing = JSON.parse(localStorage.getItem("iptv_profiles") || "[]");
        
        // Check if exists (simple check)
        let exists = false;
        if (type === 'xtream') {
             exists = existing.find(p => p.username === username && p.dns === (dns || window.dns) && p.type === 'xtream');
        } else {
             exists = existing.find(p => p.url === url && p.type === 'm3u');
        }

        if (!exists) {
            const updated = [...existing, newProfile];
            localStorage.setItem("iptv_profiles", JSON.stringify(updated));
            setProfiles(updated);
        }
    }

    const parseXtreamCredentials = (playlistUrl, fallbackUsername, fallbackPassword) => {
        let extractedUrl = playlistUrl;
        let username = fallbackUsername || "";
        let password = fallbackPassword || "";
        let dns = "";

        if (extractedUrl) {
            try {
                const normalized = extractedUrl.startsWith("http") ? extractedUrl : `http://${extractedUrl}`;
                const urlObj = new URL(normalized);
                const params = new URLSearchParams(urlObj.search);
                if (params.get('username')) username = params.get('username');
                if (params.get('password')) password = params.get('password');

                dns = `${urlObj.protocol}//${urlObj.hostname}`;
                if (urlObj.port) {
                    const port = parseInt(urlObj.port, 10);
                    const isDefault = (urlObj.protocol === 'https:' && port === 443) || (urlObj.protocol === 'http:' && port === 80);
                    if (!isDefault) dns += `:${urlObj.port}`;
                }
                if (!dns.endsWith('/')) dns += '/';
            } catch (err) {
                if (extractedUrl.includes('/get.php')) {
                    dns = extractedUrl.split('/get.php')[0] + '/';
                } else if (extractedUrl.startsWith('http')) {
                    dns = extractedUrl.endsWith('/') ? extractedUrl : `${extractedUrl}/`;
                }
            }
        }

        if (!dns && window.dns) {
            dns = window.dns.endsWith('/') ? window.dns : `${window.dns}/`;
        }

        if (dns && username && password) {
            return { dns, username, password, originUrl: playlistUrl };
        }

        return null;
    }

    const loginWithProfile = (profile) => {
        setBlur({filter:"blur(.3rem)"})
        if (profile.type === 'm3u') {
             // Handle M3U login - currently just showing a message as full implementation needs more backend changes
             setBlur({filter:"blur(0)"});
             setShowPopup({title: "Info", description: "M3U Playback is not fully supported in this version yet."});
        } else {
            auth.signin(profile.dns, profile.username, profile.password,
                () => history.push("/"),
                (title, description) => {
                    setBlur({filter:"blur(0)"}); // Reset blur on failure
                    setShowPopup({title: title, description: description});
                }
            )
        }
    }

    const removeProfile = (e, index) => {
        e.stopPropagation();
        const updated = [...profiles];
        updated.splice(index, 1);
        setProfiles(updated);
        localStorage.setItem("iptv_profiles", JSON.stringify(updated));
        if (updated.length === 0) {
            setShowProfiles(false);
            setAddingProfile(true);
        }
    }

    const closePopup = () =>{
        setBlur({filter:"blur(0)"});
        setShowPopup(false);
        if (inputRef.current) inputRef.current.focus();
    }

    return (
        <>
        <Container style={blur}>
            <Box onKeyDown={remoteController} onSubmit={login}>
                {false && (<h2>Welcome to {window.playername}</h2>)}
                <h2 className=''>
                    <svg className="d-inline-block" style={{maxWidth: "30vw", maxHeight: "18vh"}} viewBox="0 0 300 80" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style={{stopColor: "#4facfe", stopOpacity: 1}} />
                                <stop offset="100%" style={{stopColor: "#00f2fe", stopOpacity: 1}} />
                            </linearGradient>
                        </defs>
                        <text x="150" y="50" fontFamily="Arial, sans-serif" fontSize="42" fontWeight="bold" fill="url(#logoGradient)" textAnchor="middle">
                            ZFlix
                        </text>
                    </svg>
                </h2>
                
                <h5>
                    {configurePlaylist 
                        ? "Configurar Playlist"
                        : (showProfiles && !addingProfile ? "Selecione um Perfil" : "Digite suas credenciais para continuar")
                    }
                </h5>
                <br/>

                {configurePlaylist ? (
                    <>
                        <p style={{color: "#cbd5f5", fontSize: ".9rem", marginBottom: "1rem", textAlign: "center"}}>
                            Sua conta não possui uma playlist configurada.
                        </p>

                        <TabContainer>
                            <TabButton active={configMode === 'xtream'} onClick={() => setConfigMode('xtream')} type="button">Xtream Codes</TabButton>
                            <TabButton active={configMode === 'm3u'} onClick={() => setConfigMode('m3u')} type="button">M3U Playlist</TabButton>
                        </TabContainer>

                        {configMode === 'm3u' ? (
                            <>
                                <label>URL da Playlist M3U:</label>
                                <Input ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="http://exemplo.com/get.php?username=...&password=..." name="configPlaylistUrl" autoFocus onChange={(e)=> setConfigPlaylistUrl(e.target.value)} value={configPlaylistUrl} />
                            </>
                        ) : (
                            <>
                                <label>URL do Servidor (DNS):</label>
                                <Input ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="http://servidor.com:80" name="configDns" autoFocus onChange={(e)=> setConfigDns(e.target.value)} value={configDns} />
                                <label>Usuário:</label>
                                <Input className="form-control" type="text" spellCheck={false} placeholder="Seu usuário" name="configUsername" onChange={(e)=> setConfigUsername(e.target.value)} value={configUsername} />
                                <label>Senha:</label>
                                <Input className="form-control" type="password" spellCheck={false} placeholder="Sua senha" name="configPassword" onChange={(e)=> setConfigPassword(e.target.value)} value={configPassword} />
                            </>
                        )}
                        
                        <Button type="button" onClick={submitPlaylistUpdate} className="btn">Salvar e Entrar</Button>
                        <Button type="button" style={{backgroundColor: '#6c757d', borderColor: '#6c757d'}} onClick={() => {setConfigurePlaylist(false); setLoginMode('saas'); setBlur({filter:"blur(0)"});}} className="btn">Cancelar</Button>
                    </>
                ) : (
                    <>
                        {showProfiles && !addingProfile ? (
                            <>
                                {profiles.map((p, i) => (
                                    <ProfileCard key={i} onClick={() => loginWithProfile(p)}>
                                        <span style={{color: 'white', fontSize: '1.2rem'}}>
                                            {p.username} {p.type === 'm3u' ? '(M3U)' : p.type === 'saas' ? '(Conta)' : ''}
                                        </span>
                                        <i className="fas fa-trash" style={{color: '#ff4444'}} onClick={(e) => removeProfile(e, i)}></i>
                                    </ProfileCard>
                                ))}
                                {profiles.length < 2 && (
                                    <Button type="button" onClick={() => setAddingProfile(true)} className="btn">Adicionar Perfil</Button>
                                )}
                            </>
                        ) : (
                            <>
                                <TabContainer>
                                    <TabButton active={loginMode === 'xtream'} onClick={() => setLoginMode('xtream')} type="button">Xtream Codes</TabButton>
                                    <TabButton active={loginMode === 'm3u'} onClick={() => setLoginMode('m3u')} type="button">M3U Playlist</TabButton>
                                    <TabButton active={loginMode === 'saas'} onClick={() => setLoginMode('saas')} type="button">Minha Conta</TabButton>
                                    <TabButton active={loginMode === 'register'} onClick={() => setLoginMode('register')} type="button">Criar Conta</TabButton>
                                </TabContainer>

                                {loginMode === 'xtream' && (
                                    <>
                                        {!window.dns && 
                                        ([
                                            <label key="lbl-dns">URL do Provedor:</label>,
                                            <Input key="inp-dns" ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="http://domain.com:80" name="dns" autoFocus onChange={(e)=> setDns(e.target.value)} value={dns} />
                                        ])                
                                        }
                                        <label>Usuário</label>
                                        <Input ref={window.dns ? inputRef : null} className="form-control" type="text" spellCheck={false} placeholder="Usuário" name="username" autoFocus onChange={(e)=> setUsername(e.target.value)} value={username} />
                                        <label>Senha</label>
                                        <Input className="form-control" type="password" spellCheck={false} placeholder="****" name="password" onChange={(e)=> setPassword(e.target.value)} value={password}/>
                                    </>
                                )}

                                {loginMode === 'm3u' && (
                                    <>
                                        <label>URL da Playlist M3U:</label>
                                        <Input ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="http://exemplo.com/playlist.m3u" name="m3uUrl" autoFocus onChange={(e)=> setM3uUrl(e.target.value)} value={m3uUrl} />
                                    </>
                                )}

                                {loginMode === 'saas' && (
                                    <>
                                        <label>Usuário da Conta</label>
                                        <Input ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="Seu usuário cadastrado" name="saasUser" autoFocus onChange={(e)=> setSaasUsername(e.target.value)} value={saasUsername} />
                                        <label>Senha</label>
                                        <Input className="form-control" type="password" spellCheck={false} placeholder="*******" name="saasPassword" onChange={(e)=> setSaasPassword(e.target.value)} value={saasPassword}/>
                                        <p style={{color: "#cbd5f5", fontSize: ".9rem"}}>Use as credenciais criadas no painel (admin ou auto cadastro). A playlist configurada nessa conta será carregada automaticamente.</p>
                                    </>
                                )}

                                {loginMode === 'register' && (
                                    <>
                                        <label>Usuário</label>
                                        <Input ref={inputRef} className="form-control" type="text" spellCheck={false} placeholder="Seu usuário" name="regUser" autoFocus onChange={(e)=> setRegUsername(e.target.value)} value={regUsername} />
                                        <label>WhatsApp</label>
                                        <Input className="form-control" type="text" spellCheck={false} placeholder="Seu WhatsApp" name="regWhatsapp" onChange={(e)=> setRegWhatsapp(e.target.value)} value={regWhatsapp} />
                                        <label>Senha</label>
                                        <Input className="form-control" type="password" spellCheck={false} placeholder="Sua senha" name="regPass" onChange={(e)=> setRegPassword(e.target.value)} value={regPassword}/>
                                        <p style={{color: "#cbd5f5", fontSize: ".9rem"}}>Crie sua conta para ter acesso a playlist exclusiva.</p>
                                    </>
                                )}

                                <Button type="button" value="1" onClick={login} className="btn">
                                    {loginMode === 'm3u' ? 'Salvar' : loginMode === 'register' ? 'Cadastrar' : 'Entrar'}
                                </Button>
                                {profiles.length > 0 && (
                                    <Button type="button" style={{backgroundColor: '#6c757d', borderColor: '#6c757d'}} onClick={() => {setAddingProfile(false); setShowProfiles(true);}} className="btn">Voltar para Perfis</Button>
                                )}
                            </>
                        )}
                    </>
                )}
                <ContactInfo>
                    <div className="icons">
                        <a href="https://instagram.com/csdigitalz" target="_blank" rel="noopener noreferrer" title="Instagram" className="icon-link">
                            <i className="fab fa-instagram"></i>
                        </a>
                        <a href="https://wa.me/5521981397405" target="_blank" rel="noopener noreferrer" title="WhatsApp" className="icon-link">
                            <i className="fab fa-whatsapp"></i>
                        </a>
                    </div>
                    <div className="credits">
                        Criado por <a href="https://instagram.com/csdigitalz" target="_blank" rel="noopener noreferrer">CsDigitalZ</a> - Peça o seu software
                    </div>
                </ContactInfo>
            </Box>
        </Container>
        {showPopup && <Popup unsecure={true} title={showPopup.title} description={showPopup.description} icon={"fas fa-user-times"}  onclick={closePopup}/>}
        {m3u8 && (
            <Popup unsecure={true} error={false} title={"Informações"} description={"Para entrar, use seu usuário e senha da playlist.<br/>ZFlix Web Player reproduz canais ao vivo no formato M3U8.<br/>A conversão será feita automaticamente se os streams estiverem no formato Xtreamcodes (isso não afetará sua playlist)."} icon={"fas fa-info-circle"} onclick={()=>  {Cookies.set("m3u8_play",1,{ expires: 365 }); setM3u8(!m3u8);}}/>
        )}
        {/*showKeyboard !== false && isMag && (<KeyboardOverlay onValueChange={onChangeKeyboard} onKeyboardClose={onKeyboardClose} itemValue={showKeyboard}/>)*/}
        </>
    )
}

export default Login