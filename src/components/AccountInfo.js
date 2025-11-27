import React, {useState,useEffect,useRef} from 'react'
import "./MainMenu/MainMenu"
import styled from "styled-components"
import {getInfo, logout, getToken} from "../other/user_info"
import  {useHistory}  from 'react-router-dom'
import {useSelector, useDispatch} from "react-redux"
import {setH24} from "../actions/h24"
import Popup from "./Popup/Popup"

const Container = styled.div`
background-color: #212529;
position:absolute;
width:100%;
height:100%;
top:0;
left:0;
`

const Box = styled.div`
position: fixed;
z-index: 98;
&:before, &:after {
	content: "";
	position: fixed;
	width: 100vw;
	height: 100vh;
	background: rgba(20, 21, 26,0.6);
	border-bottom-left-radius: 200%;
	z-index: -1;
	-webkit-transition: -webkit-transform cubic-bezier(0.77, 0, 0.175, 1) 0.6s, border-radius linear 0.8s;
	transition: -webkit-transform cubic-bezier(0.77, 0, 0.175, 1) 0.6s, border-radius linear 0.8s;
	transition: transform cubic-bezier(0.77, 0, 0.175, 1) 0.6s, border-radius linear 0.8s;
	transition: transform cubic-bezier(0.77, 0, 0.175, 1) 0.6s, -webkit-transform cubic-bezier(0.77, 0, 0.175, 1) 0.6s, border-radius linear 0.8s;
	-webkit-transform: translateX(100%) translateY(-100%);
          transform: translateX(100%) translateY(-100%);
}
&:after {
	background: rgba(9,9,12,1);
	-webkit-transition-delay: 0s;
          transition-delay: 0s;
}
&:before {
	-webkit-transition-delay: .2s;
    transition-delay: .2s;
}
`

const Li = styled.li`
font-size: 3rem;
text-align: left;

& > button{
    text-transform: none !important;
}

& > button:after{
    height: 0px !important;    
}
`

const Button = styled.button`
color: #fff;
background-color: var(--first-color) !important;
transition: all .5s ease;
width:100%;

&:after{
    height: 0px !important;
}

&:hover, &:focus{
    background-color: #829196;
    color:white;
    border-color: #829196;
    box-shadow: 0 0 0 0.2rem #82919608;
    transition: all .5s ease;
}
`

const ButtonLogout = styled.button`
color: #fff;
background-color: var(--second-color) !important;
transition: all .5s ease;
width:100%;

&:after{
    height: 0px !important;
}

&:hover, &:focus{
    background-color: var(--second-color) !important;
    color:white;
    border-color: #829196;
    box-shadow: 0 0 0 0.2rem #82919608;
    transition: all .5s ease;
}
`
const Checkbox = styled.input`
font-size: 3rem;
height: 3rem;
width: 3rem;
`

const Input = styled.input`
width: 100%;
padding: 0.5rem;
border-radius: 0.25rem;
border: 1px solid #ced4da;
background-color: #fff;
color: #495057;
font-size: 1.5rem;
margin-bottom: 1rem;
`

const AccountInfo = () => {
    const [style, setStyle] = useState();
    const info = getInfo();
	const history = useHistory();
    const dispatch = useDispatch()
    const h24 = useSelector(state => state.h24)

    const [isEditingPlaylist, setIsEditingPlaylist] = useState(false);
    const [newPlaylistUrl, setNewPlaylistUrl] = useState("");
    const [popup, setPopup] = useState(null);

    useEffect(() => {
		setTimeout(()=>{
			setStyle("nav-active");
            document.getElementById("info-back").focus();
		},10)
    },[]);

    
    const back = (page) =>{
		setStyle();
        setTimeout(()=>{
		    history.goBack();
        },600)
	}

    const handleUpdatePlaylist = async () => {
        if (!newPlaylistUrl) {
            setPopup({title: "Erro", description: "Informe a URL da playlist"});
            return;
        }

        const token = getToken(); // We need to implement/expose this in user_info.js
        
        // If token is not available in getInfo(), we might need to store it in Cookies or localStorage during login
        // For now, let's assume we can get it. If not, this feature requires token persistence.
        
        if (!token) {
             setPopup({title: "Erro", description: "Sessão inválida. Faça login novamente."});
             return;
        }

        try {
            const response = await fetch('/api/update_playlist.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                },
                body: JSON.stringify({ playlist_url: newPlaylistUrl })
            });

            const data = await response.json();

            if (data.success) {
                setPopup({title: "Sucesso", description: "Playlist atualizada! Você será desconectado para aplicar as alterações."});
                setTimeout(() => {
                    logout();
                }, 3000);
            } else {
                setPopup({title: "Erro", description: data.error || "Erro ao atualizar playlist"});
            }
        } catch (error) {
            setPopup({title: "Erro", description: "Erro de conexão com o servidor"});
        }
    }

    return (
        <Container className={style}>
            <Box className="nav">
	        	<div className="nav__content">
	        		<ul tabIndex={0} className="nav__list" style={{padding: "0 20%"}}>
                        <h1 style={{color: 'white', textAlign: 'center', marginBottom: '2rem'}}>Conta</h1>
						<Li tabIndex={-1} className="nav__list-item">Usuário: <button className="hover-target">{info.username}</button></Li>
	        			{/*<Li tabIndex={-1} className="nav__list-item">Senha: <button className="hover-target">{info.password}</button></Li>*/}
	        			<Li tabIndex={-1} className="nav__list-item">Conexões simultâneas: <button className="hover-target">{info.max_connections}</button></Li>
	        			<Li tabIndex={-1} className="nav__list-item">Expira em: <button className="hover-target">{info.expiry ? info.expiry.toGMTString() : 'N/A'}</button></Li>
	        			<Li tabIndex={-1} className="nav__list-item">{info.message}</Li>
                        
                        <Li tabIndex={-1} className="nav__list-item">
                            <div class="form-check" style={{paddingLeft: "0rem"}}>
                              <Checkbox class="form-check-input" type="checkbox" defaultChecked={h24==="HH:MM"} onChange={()=>dispatch(setH24(h24!=="HH:MM"))} id="h24"/>
                              <label class="form-check-label" for="h24" style={{paddingLeft: "1.5rem"}}>
                                Usar formato 24H
                              </label>
                            </div>
                        </Li>

                        <Li tabIndex={-1} className="nav__list-item">
                            {!isEditingPlaylist ? (
                                <Button className="form-control" onClick={() => setIsEditingPlaylist(true)}>Atualizar Playlist</Button>
                            ) : (
                                <div style={{backgroundColor: 'rgba(255,255,255,0.1)', padding: '1rem', borderRadius: '0.5rem'}}>
                                    <label style={{color: 'white', fontSize: '1.5rem'}}>Nova URL M3U:</label>
                                    <Input 
                                        type="text" 
                                        placeholder="http://..." 
                                        value={newPlaylistUrl} 
                                        onChange={(e) => setNewPlaylistUrl(e.target.value)} 
                                    />
                                    <div className="row">
                                        <div className="col-6">
                                            <Button className="form-control" onClick={handleUpdatePlaylist}>Salvar</Button>
                                        </div>
                                        <div className="col-6">
                                            <ButtonLogout className="form-control" onClick={() => setIsEditingPlaylist(false)}>Cancelar</ButtonLogout>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </Li>

                        <div class="row" style={{marginTop: '2rem'}}>
                            <div class="col-8">
                                <Li autoFocus tabIndex={-1} className="nav__list-item" id="info-back" onClick={() => back()}><Button className="form-control">VOLTAR</Button></Li>
                            </div>
                            <div class="col-4">
                                <Li tabIndex={-1} className="nav__list-item" onClick={logout}><ButtonLogout className="form-control">SAIR</ButtonLogout></Li>
                            </div>
                        </div>

	        		</ul>
	        	</div>
	        </Box>
            {popup && <Popup unsecure={true} title={popup.title} description={popup.description} icon={"fas fa-info-circle"} onclick={() => setPopup(null)} />}
        </Container>
    )
}

export default AccountInfo