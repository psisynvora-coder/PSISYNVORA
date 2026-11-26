import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/pendaftaran')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), '')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '12345')
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.verifyMatch(WebUI.getUrl(), '.*/pendaftaran.*', true)

WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Andi Pratama')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '0812345')
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.verifyMatch(WebUI.getUrl(), '.*/pendaftaran.*', true)
WebUI.closeBrowser()
